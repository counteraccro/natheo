<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture et écriture des menus par l'API d'administration
 */

namespace App\Service\Api\Admin\Content\Menu;

use App\Enum\Admin\System\Option\SystemOption;
use App\Api\V2\Exception\ConflictException;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Mapper\Admin\Content\Page\AdminPageMapper;
use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Menu\MenuElement;
use App\Entity\Admin\Content\Menu\MenuElementTranslation;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageDraft;
use App\Entity\Admin\Content\Page\PageTranslation;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Content\Menu\MenuElementLink;
use App\Enum\Admin\Content\Menu\MenuPageLock;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Content\Page\PageValidationStatus;
use App\Enum\Admin\System\User\Role;
use App\Repository\Admin\Content\Menu\MenuElementRepository;
use App\Repository\Admin\Content\Menu\MenuRepository;
use App\Repository\Admin\Content\Page\PageDraftRepository;
use App\Repository\Admin\Content\Page\PageRepository;
use App\Repository\Admin\Content\Page\PageTranslationRepository;
use App\Security\Voter\ContentVoter;
use App\Service\Api\AppApiService;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiAdminMenuService extends AppApiService
{
    /**
     * Page de la collection d'administration (voir MenuRepository::getAdminCollection())
     * @param AdminCollectionQuery $query
     * @param MenuPosition|null $position
     * @return Paginator
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getCollection(AdminCollectionQuery $query, ?MenuPosition $position): Paginator
    {
        return $this->getMenuRepository()->getAdminCollection($query, $position?->value);
    }

    /**
     * @param int $id
     * @return Menu|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function find(int $id): ?Menu
    {
        return $this->getMenuRepository()->find($id);
    }

    /**
     * @param int $id
     * @return MenuElement|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findElement(int $id): ?MenuElement
    {
        /** @var MenuElement|null $element */
        $element = $this->getRepository(MenuElement::class)->find($id);
        return $element;
    }

    /**
     * @param int[] $ids
     * @return Page[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findPages(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        /** @var Page[] $pages */
        $pages = $this->getRepository(Page::class)->findBy(['id' => $ids]);
        return $pages;
    }

    /**
     * Éléments du menu, sous-éléments compris, triés par position
     * @param Menu $menu
     * @return MenuElement[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getTree(Menu $menu): array
    {
        /** @var MenuElementRepository $repository */
        $repository = $this->getRepository(MenuElement::class);
        return $repository->findAdminTree($menu);
    }

    /**
     * Statut, état, catégorie et traductions des pages $ids, indexés par page
     * @param int[] $ids
     * @return array<int, array{status: int, disabled: bool, category: int, translations: array<string, array{title: string, slug: string}>}>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getPageStates(array $ids): array
    {
        /** @var PageRepository $pageRepository */
        $pageRepository = $this->getRepository(Page::class);
        $states = [];
        foreach ($pageRepository->findAdminStates($ids) as $row) {
            $states[(int) $row['id']] = [
                'status' => (int) $row['status'],
                'disabled' => (bool) $row['disabled'],
                'category' => (int) $row['category'],
                'translations' => [],
            ];
        }
        foreach ($this->getPageTranslations($ids) as $id => $translations) {
            if (isset($states[$id])) {
                $states[$id]['translations'] = $translations;
            }
        }
        return $states;
    }

    /**
     * Titre et slug par langue des pages $ids, indexés par page puis par langue
     * @param int[] $ids
     * @return array<int, array<string, array{title: string, slug: string}>>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getPageTranslations(array $ids): array
    {
        /** @var PageTranslationRepository $repository */
        $repository = $this->getRepository(PageTranslation::class);
        return $repository->findTitlesByPages($ids);
    }

    /**
     * Titre des pages $ids dans la langue de contenu, à défaut dans la langue par défaut du site
     * @param int[] $ids
     * @return array<int, string>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getPageTitles(array $ids): array
    {
        $locale = $this->getContentLocale();
        $defaultLocale = $this->getDefaultLocale();
        return array_map(
            fn(array $translations) => AdminPageMapper::titleOf($translations, $locale, $defaultLocale),
            $this->getPageTranslations($ids),
        );
    }

    /**
     * Supprime un menu, ses éléments avec lui, et le retire des brouillons de pages
     * @param Menu $menu
     * @return void
     * @throws ConflictException menu par défaut, ou affiché par une page
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function delete(Menu $menu): void
    {
        $translator = $this->getTranslator();
        if ($menu->isDefaultMenu()) {
            throw new ConflictException($translator->trans('menu.error.default.delete', domain: 'menu'));
        }
        $pages = $menu->getPages()->count();
        if ($pages > 0) {
            throw new ConflictException($translator->trans('menu.error.delete_pages', ['nb' => $pages], 'menu'));
        }

        $this->getEntityManager()->wrapInTransaction(function () use ($menu) {
            $this->removeFromDrafts((int) $menu->getId());
            $this->getEntityManager()->remove($menu);
            $this->getEntityManager()->flush();
        });
    }

    /**
     * Vrai si $candidate est l'élément $elementId ou l'un de ses descendants
     * @param MenuElement $candidate
     * @param int $elementId
     * @return bool
     */
    public function isSelfOrDescendant(MenuElement $candidate, int $elementId): bool
    {
        for ($element = $candidate; $element !== null; $element = $element->getParent()) {
            if ((int) $element->getId() === $elementId) {
                return true;
            }
        }
        return false;
    }

    /**
     * Crée un élément en dernière position de son parent
     * @param Menu $menu
     * @param MenuElement|null $parent élément du même menu, premier niveau si null
     * @param array<string, array{label: string, url: string|null}> $texts libellé et lien par langue
     * @param Page|null $page page liée, quand $link vaut PAGE
     * @param string $target valeur de MenuLinkTarget
     * @param bool $disabled
     * @param string|null $layout slug de MenuType, mise en page du sous-menu, celle du menu si null
     * @param MenuElementLink $link destination
     * @return MenuElement
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function createElement(
        Menu $menu,
        ?MenuElement $parent,
        array $texts,
        ?Page $page,
        string $target,
        bool $disabled = false,
        ?string $layout = null,
        MenuElementLink $link = MenuElementLink::URL,
    ): MenuElement {
        $element = (new MenuElement())
            ->setPage($link === MenuElementLink::PAGE ? $page : null)
            ->setLinkTarget($target)
            ->setDisabled($disabled)
            ->setLayout(MenuType::tryFromSlug((string) $layout)?->value)
            ->setRenderOrder(count($this->getSiblings($menu, $parent)) + 1);
        $menu->addMenuElement($element);
        $parent?->addChild($element);
        $this->applyElementTexts($element, $texts, $link);
        $menu->setUpdateAt(new \DateTimeImmutable());

        $this->getEntityManager()->persist($element);
        $this->getEntityManager()->flush();
        return $element;
    }

    /**
     * Modifie un élément, une valeur null restant inchangée. Changer de parent renumérote l'ancien et le nouveau
     * niveau, l'élément arrivant en dernier sauf position donnée
     * @param MenuElement $element
     * @param array<string, array{label: string, url: string|null}> $texts libellés et liens modifiés par langue
     * @param bool|null $disabled
     * @param string|null $target
     * @param array{0: MenuElement|null}|null $parent nouveau parent dans un tableau, null pour le garder
     * @param array{0: Page|null}|null $page nouvelle page dans un tableau, null pour la garder
     * @param int|null $position
     * @param array{0: string|null}|null $layout slug de MenuType dans un tableau (null pour celle du menu), null
     *   pour la garder
     * @param MenuElementLink|null $link nouvelle destination, null pour la garder ; une autre que PAGE retire la
     *   page
     * @return MenuElement
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function updateElement(
        MenuElement $element,
        array $texts = [],
        ?bool $disabled = null,
        ?string $target = null,
        ?array $parent = null,
        ?array $page = null,
        ?int $position = null,
        ?array $layout = null,
        ?MenuElementLink $link = null,
    ): MenuElement {
        $menu = $element->getMenu();
        if ($menu === null) {
            return $element;
        }
        if ($layout !== null) {
            $element->setLayout(MenuType::tryFromSlug((string) $layout[0])?->value);
        }
        if ($disabled !== null) {
            $element->setDisabled($disabled);
        }
        if ($target !== null) {
            $element->setLinkTarget($target);
        }
        if ($page !== null) {
            $element->setPage($page[0]);
        }
        if ($link !== null && $link !== MenuElementLink::PAGE) {
            $element->setPage(null);
        }
        $this->applyElementTexts($element, $texts, $link);

        $source = $element->getParent();
        if ($parent !== null && $parent[0] !== $source) {
            $source?->getChildren()->removeElement($element);
            $this->renumber(array_filter($this->getSiblings($menu, $source), fn($sibling) => $sibling !== $element));
            $element->setParent(null);
            $parent[0]?->addChild($element);
            $element->setRenderOrder(PHP_INT_MAX);
            $position ??= PHP_INT_MAX;
        }
        if ($position !== null) {
            $this->moveElementTo($this->getSiblings($menu, $element->getParent()), $element, $position);
        }
        $menu->setUpdateAt(new \DateTimeImmutable());
        $this->getEntityManager()->flush();
        return $element;
    }

    /**
     * Supprime un élément avec ses descendants, les éléments suivants remontent
     * @param MenuElement $element
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function deleteElement(MenuElement $element): void
    {
        $menu = $element->getMenu();
        $parent = $element->getParent();
        $parent?->getChildren()->removeElement($element);
        if ($menu !== null) {
            $this->renumber(array_filter($this->getSiblings($menu, $parent), fn($sibling) => $sibling !== $element));
            $this->removeWithDescendants($menu, $element);
            $menu->setUpdateAt(new \DateTimeImmutable());
        }
        $this->getEntityManager()->flush();
    }

    /**
     * Éléments d'un niveau triés par position puis identifiant, en mémoire
     * @param Menu $menu
     * @param MenuElement|null $parent premier niveau si null
     * @return MenuElement[]
     */
    private function getSiblings(Menu $menu, ?MenuElement $parent): array
    {
        $siblings =
            $parent?->getChildren()->toArray() ??
            $menu->getMenuElements()->filter(fn(MenuElement $element) => $element->getParent() === null)->toArray();
        usort(
            $siblings,
            fn(MenuElement $a, MenuElement $b) => [$a->getRenderOrder(), $a->getId() ?? PHP_INT_MAX] <=> [
                $b->getRenderOrder(),
                $b->getId() ?? PHP_INT_MAX,
            ],
        );
        return $siblings;
    }

    /**
     * Place $element à $position parmi $siblings ($element compris) puis les renumérote à partir de 1
     * @param MenuElement[] $siblings
     * @param MenuElement $element
     * @param int $position
     * @return void
     */
    private function moveElementTo(array $siblings, MenuElement $element, int $position): void
    {
        $siblings = array_values(array_filter($siblings, fn($sibling) => $sibling !== $element));
        array_splice($siblings, max(0, min($position - 1, count($siblings))), 0, [$element]);
        $this->renumber($siblings);
    }

    /**
     * @param MenuElement[] $elements éléments triés
     * @return void
     */
    private function renumber(array $elements): void
    {
        foreach (array_values($elements) as $i => $element) {
            $element->setRenderOrder($i + 1);
        }
    }

    /**
     * Retire l'élément et ses descendants du menu, pour que l'orphanRemoval les supprime avec leurs traductions
     * @param Menu $menu
     * @param MenuElement $element
     * @return void
     */
    private function removeWithDescendants(Menu $menu, MenuElement $element): void
    {
        foreach ($element->getChildren()->toArray() as $child) {
            $this->removeWithDescendants($menu, $child);
        }
        $menu->removeMenuElement($element);
    }

    /**
     * Libellé et lien de chaque langue reçue ; les liens externes sont vidés quand l'élément mène à une page ou
     * n'a pas de lien
     * @param MenuElement $element
     * @param array<string, array{label: string, url: string|null}> $texts
     * @param MenuElementLink|null $link destination choisie, null quand elle ne change pas
     * @return void
     */
    private function applyElementTexts(MenuElement $element, array $texts, ?MenuElementLink $link): void
    {
        $existing = [];
        foreach ($element->getMenuElementTranslations() as $translation) {
            $existing[(string) $translation->getLocale()] = $translation;
        }
        foreach ($texts as $locale => $text) {
            $translation = $existing[$locale] ?? null;
            if ($translation === null) {
                $translation = (new MenuElementTranslation())->setLocale($locale);
                $element->addMenuElementTranslation($translation);
                $existing[$locale] = $translation;
            }
            $translation->setTextLink(trim($text['label']));
            if ($text['url'] !== null) {
                $translation->setExternalLink(trim($text['url']) ?: null);
            }
        }
        if ($element->getPage() !== null || $link === MenuElementLink::NONE) {
            foreach ($existing as $translation) {
                $translation->setExternalLink(null);
            }
        }
    }

    /**
     * Retire le défaut des autres menus de la position du menu
     * @param Menu $menu
     * @return Menu[] menus modifiés
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function unsetOtherDefaults(Menu $menu): array
    {
        if (!$menu->isDefaultMenu()) {
            return [];
        }
        $others = $this->getMenuRepository()->findDefaultsByPosition((int) $menu->getPosition(), $menu->getId());
        foreach ($others as $other) {
            $other->setDefaultMenu(false);
        }
        return $others;
    }

    /**
     * Retire le menu de la liste des menus des brouillons de pages, pour qu'un id disparu n'y reste pas
     * @param int $menuId
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function removeFromDrafts(int $menuId): void
    {
        /** @var PageDraftRepository $repository */
        $repository = $this->getRepository(PageDraft::class);
        foreach ($repository->findContaining((string) $menuId) as $draft) {
            $data = $draft->getData();
            $menus = array_map('intval', $data['menus'] ?? []);
            if (!in_array($menuId, $menus, true)) {
                continue;
            }
            $data['menus'] = array_values(array_filter($menus, fn(int $id) => $id !== $menuId));
            $draft->setData($data);
        }
    }

    /**
     * Nombre de menus par défaut actifs de chaque position, dans l'ordre des positions
     * @return array<string, int> nombre indexé par slug de MenuPosition
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function countActiveDefaults(): array
    {
        $counts = $this->getMenuRepository()->countActiveDefaultsByPosition();
        $result = [];
        foreach (MenuPosition::cases() as $position) {
            $result[$position->getSlug()] = $counts[$position->value] ?? 0;
        }
        return $result;
    }

    /**
     * Crée un menu sans élément
     * @param User|null $user auteur
     * @param string $name
     * @param MenuPosition $position
     * @param MenuType $type
     * @param bool $disabled
     * @param bool $defaultMenu
     * @return array{0: Menu, 1: Menu[]} menu créé et menus qui ont perdu le défaut
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function create(
        ?User $user,
        string $name,
        MenuPosition $position,
        MenuType $type,
        bool $disabled = false,
        bool $defaultMenu = false,
    ): array {
        $menu = (new Menu())
            ->setUser($user)
            ->setName(trim($name))
            ->setPosition($position->value)
            ->setType($type->value)
            ->setDisabled($disabled)
            ->setDefaultMenu($defaultMenu);

        $unset = [];
        $this->getEntityManager()->wrapInTransaction(function () use ($menu, &$unset) {
            $this->getEntityManager()->persist($menu);
            $unset = $this->unsetOtherDefaults($menu);
            $this->getEntityManager()->flush();
        });
        return [$menu, $unset];
    }

    /**
     * Modifie un menu, une valeur null restant inchangée. Un menu par défaut, nouveau ou déplacé, retire le défaut des
     * autres menus de sa position ; une page du menu, ajoutée ou gardée lors d'un changement de position, quitte
     * l'autre menu de la position
     * @param Menu $menu
     * @param string|null $name
     * @param MenuPosition|null $position
     * @param MenuType|null $type
     * @param bool|null $disabled
     * @param bool|null $defaultMenu
     * @param Page[]|null $pages liste complète des pages qui affichent le menu
     * @return array{unset: Menu[], moved: list<array{page: Page, from: Menu}>} menus qui ont perdu le défaut, pages
     *   qui ont quitté un autre menu
     * @throws ConflictException menu par défaut désactivé, menu désactivé défini par défaut ou qui reçoit une page,
     *   page dont l'état réserve ses menus à un administrateur
     * @throws ForbiddenException page que l'utilisateur ne peut pas modifier
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function update(
        Menu $menu,
        ?string $name = null,
        ?MenuPosition $position = null,
        ?MenuType $type = null,
        ?bool $disabled = null,
        ?bool $defaultMenu = null,
        ?array $pages = null,
    ): array {
        $willBeDefault = $defaultMenu ?? (bool) $menu->isDefaultMenu();
        $willBeDisabled = $disabled ?? (bool) $menu->isDisabled();
        if ($willBeDefault && $willBeDisabled) {
            throw new ConflictException(
                $this->getTranslator()->trans(
                    $defaultMenu === null ? 'menu.error.default.disabled' : 'menu.error.switch.default.disabled',
                    domain: 'menu',
                ),
            );
        }

        $newPosition = $position?->value ?? (int) $menu->getPosition();
        $pageChanges = $this->getPageChanges($menu, $pages, $newPosition);
        if ($willBeDisabled && $pageChanges['added'] !== []) {
            throw new ConflictException($this->getTranslator()->trans('menu.error.disabled_new_page', domain: 'menu'));
        }
        $this->denyPageChanges($pageChanges);

        $claimsDefault =
            $willBeDefault &&
            (!$menu->isDefaultMenu() || ($position !== null && $position->value !== $menu->getPosition()));
        if ($name !== null) {
            $menu->setName(trim($name));
        }
        if ($position !== null) {
            $menu->setPosition($position->value);
        }
        if ($type !== null) {
            $menu->setType($type->value);
        }
        if ($disabled !== null) {
            $menu->setDisabled($disabled);
        }
        $menu->setDefaultMenu($willBeDefault);
        $menu->setUpdateAt(new \DateTimeImmutable());

        $unset = [];
        $this->getEntityManager()->wrapInTransaction(function () use ($menu, $claimsDefault, $pageChanges, &$unset) {
            if ($claimsDefault) {
                $unset = $this->unsetOtherDefaults($menu);
            }
            $this->applyPageChanges($menu, $pageChanges);
            $this->getEntityManager()->flush();
        });
        return ['unset' => $unset, 'moved' => $pageChanges['moved']];
    }

    /**
     * Pages ajoutées et retirées du menu, pages gardées quand sa position change, et pages qui quittent un autre menu
     * de la position $position
     * @param Menu $menu
     * @param Page[]|null $pages liste complète demandée, null pour garder les pages actuelles
     * @param int $position position du menu après la modification
     * @return array{added: array<int, Page>, removed: array<int, Page>, repositioned: array<int, Page>,
     *   moved: list<array{page: Page, from: Menu}>}
     */
    private function getPageChanges(Menu $menu, ?array $pages, int $position): array
    {
        $current = [];
        foreach ($menu->getPages() as $page) {
            $current[(int) $page->getId()] = $page;
        }
        $target = $current;
        if ($pages !== null) {
            $target = [];
            foreach ($pages as $page) {
                $target[(int) $page->getId()] = $page;
            }
        }
        $added = array_diff_key($target, $current);
        $repositioned = $position !== (int) $menu->getPosition() ? array_intersect_key($target, $current) : [];

        $moved = [];
        foreach ($added + $repositioned as $page) {
            foreach ($page->getMenus() as $other) {
                if ($other !== $menu && (int) $other->getPosition() === $position) {
                    $moved[] = ['page' => $page, 'from' => $other];
                }
            }
        }

        return [
            'added' => $added,
            'removed' => array_diff_key($current, $target),
            'repositioned' => $repositioned,
            'moved' => $moved,
        ];
    }

    /**
     * Refuse le changement des menus d'une page que l'utilisateur ne peut pas modifier (403), ou dont l'état réserve
     * ses menus à un administrateur (409) : en ligne avec la validation des pages active, en attente, archivée
     * @param array{added: array<int, Page>, removed: array<int, Page>, repositioned: array<int, Page>,
     *   moved: list<array{page: Page, from: Menu}>} $changes
     * @return void
     * @throws ConflictException
     * @throws ForbiddenException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function denyPageChanges(array $changes): void
    {
        $touched = $changes['added'] + $changes['removed'];
        foreach ($changes['moved'] as $move) {
            $touched[(int) $move['page']->getId()] = $move['page'];
        }
        if ($touched === []) {
            return;
        }

        $translator = $this->getTranslator();
        $titles = $this->getPageTitles(array_keys($touched));
        foreach ($touched as $id => $page) {
            $lock = $this->getPageMenuLock($page);
            if ($lock === null) {
                continue;
            }
            $message = $translator->trans($lock->getErrorKey(), ['title' => $titles[$id] ?? (string) $id], 'menu');
            throw $lock === MenuPageLock::FORBIDDEN
                ? new ForbiddenException($message)
                : new ConflictException($message);
        }
    }

    /**
     * Raison pour laquelle l'utilisateur ne peut pas changer les menus de la page : droit de modification, puis
     * hors administrateur état archivé, en attente, ou en ligne avec la validation des pages active ; null s'il le peut
     * @param Page $page
     * @return MenuPageLock|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getPageMenuLock(Page $page): ?MenuPageLock
    {
        return $this->getPageMenuLocker()($page, $this->getSecurity()->isGranted(ContentVoter::EDIT, $page));
    }

    /**
     * Calcul de getPageMenuLock() pour plusieurs pages : rôle administrateur lu une fois, validation des pages au
     * premier besoin
     * @return \Closure(Page, bool): ?MenuPageLock page et droit de la modifier → raison du refus
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getPageMenuLocker(): \Closure
    {
        $admin = $this->getSecurity()->isGranted(Role::ADMIN->value);
        $systemOptions = $this->getSystemOptions();
        $validation = null;
        return function (Page $page, bool $canEdit) use ($admin, $systemOptions, &$validation): ?MenuPageLock {
            if (!$canEdit) {
                return MenuPageLock::FORBIDDEN;
            }
            if ($admin) {
                return null;
            }
            return match (true) {
                $page->getStatus() === PageStatus::ARCHIVED->value => MenuPageLock::ARCHIVED,
                $page->getValidationStatus() === PageValidationStatus::PENDING->value => MenuPageLock::PENDING,
                $page->isPublished() && ($validation ??= $systemOptions->bool(SystemOption::PAGE_VALIDATION))
                    => MenuPageLock::VALIDATION,
                default => null,
            };
        };
    }

    /**
     * Rattache et détache les pages, retire les pages déplacées de leur ancien menu, puis reporte ces changements
     * dans les brouillons des pages
     * @param Menu $menu
     * @param array{added: array<int, Page>, removed: array<int, Page>, repositioned: array<int, Page>,
     *   moved: list<array{page: Page, from: Menu}>} $changes
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function applyPageChanges(Menu $menu, array $changes): void
    {
        foreach ($changes['removed'] as $page) {
            $page->removeMenu($menu);
        }
        foreach ($changes['added'] as $page) {
            $page->addMenu($menu);
        }
        foreach ($changes['moved'] as $move) {
            $move['page']->removeMenu($move['from']);
            $move['from']->setUpdateAt(new \DateTimeImmutable());
        }

        $pages = $changes['added'] + $changes['removed'] + $changes['repositioned'];
        if ($pages === []) {
            return;
        }
        /** @var PageDraft[] $drafts */
        $drafts = $this->getRepository(PageDraft::class)->findBy(['page' => array_values($pages)]);
        if ($drafts === []) {
            return;
        }
        $positionIds = $this->getMenuRepository()->findIdsByPosition((int) $menu->getPosition());
        foreach ($drafts as $draft) {
            $pageId = (int) $draft->getPage()?->getId();
            $this->syncDraftMenus(
                $draft,
                $menu,
                $positionIds,
                isset($changes['added'][$pageId]) ? true : (isset($changes['removed'][$pageId]) ? false : null),
            );
        }
    }

    /**
     * Reporte les menus d'une page dans son brouillon, sinon la publication du brouillon annulerait le changement.
     * Un brouillon qui affiche le menu perd les autres menus de sa position
     * @param PageDraft $draft
     * @param Menu $menu
     * @param int[] $positionIds ids des menus de la position du menu
     * @param bool|null $attach true pour ajouter le menu, false pour le retirer, null pour le garder tel quel
     * @return void
     */
    private function syncDraftMenus(PageDraft $draft, Menu $menu, array $positionIds, ?bool $attach): void
    {
        $data = $draft->getData();
        // Sans liste, la publication du brouillon garde les menus de la page en ligne
        if (!isset($data['menus']) || !is_array($data['menus'])) {
            return;
        }
        $menuId = (int) $menu->getId();
        $ids = array_values(array_filter(array_map('intval', $data['menus']), fn(int $id) => $id > 0));
        $shown = $attach ?? in_array($menuId, $ids, true);
        $ids = array_values(array_filter($ids, fn(int $id) => $id !== $menuId));
        if ($shown) {
            $ids = [...array_values(array_diff($ids, $positionIds)), $menuId];
        }
        $data['menus'] = $ids;
        $draft->setData($data);
    }

    /**
     * Indique si un lien externe est autorisé : http(s), mailto, tel ou chemin relatif « /… »
     * @param string|null $link
     * @return bool
     */
    public function isAllowedExternalLink(?string $link): bool
    {
        $link = trim((string) $link);
        // « //domaine » est une URL externe sans schéma : refusée comme chemin relatif
        return (bool) preg_match('#^(https?://|mailto:|tel:|/(?!/))#i', $link);
    }

    /**
     * @return MenuRepository
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getMenuRepository(): MenuRepository
    {
        /** @var MenuRepository $repository */
        $repository = $this->getRepository(Menu::class);
        return $repository;
    }
}
