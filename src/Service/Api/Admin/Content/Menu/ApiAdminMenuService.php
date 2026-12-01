<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture et écriture des menus par l'API d'administration
 */

namespace App\Service\Api\Admin\Content\Menu;

use App\Api\V2\Exception\ConflictException;
use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Menu\MenuElement;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageDraft;
use App\Entity\Admin\Content\Page\PageTranslation;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use App\Repository\Admin\Content\Menu\MenuElementRepository;
use App\Repository\Admin\Content\Menu\MenuRepository;
use App\Repository\Admin\Content\Page\PageRepository;
use App\Repository\Admin\Content\Page\PageTranslationRepository;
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
        $translations = [];
        foreach ($repository->findTitlesByPages($ids) as $row) {
            $translations[(int) $row['pageId']][$row['locale']] = [
                'title' => (string) $row['title'],
                'slug' => (string) $row['slug'],
            ];
        }
        return $translations;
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
     * autres menus de sa position
     * @param Menu $menu
     * @param string|null $name
     * @param MenuPosition|null $position
     * @param MenuType|null $type
     * @param bool|null $disabled
     * @param bool|null $defaultMenu
     * @return Menu[] menus qui ont perdu le défaut
     * @throws ConflictException menu par défaut désactivé, ou menu désactivé défini par défaut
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
        $menu->setUpdateAt(new \DateTime());

        $unset = [];
        $this->getEntityManager()->wrapInTransaction(function () use ($menu, $claimsDefault, &$unset) {
            if ($claimsDefault) {
                $unset = $this->unsetOtherDefaults($menu);
            }
            $this->getEntityManager()->flush();
        });
        return $unset;
    }

    /**
     * Supprime un menu, ses éléments avec lui, et le retire des brouillons de pages
     * @param Menu $menu
     * @return void
     * @throws ConflictException menu par défaut, ou affiché par une page en ligne
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function delete(Menu $menu): void
    {
        $translator = $this->getTranslator();
        if ($menu->isDefaultMenu()) {
            throw new ConflictException($translator->trans('menu.error.default.delete', domain: 'menu'));
        }
        $online = $menu->getPages()->filter(fn(Page $page) => $page->isPublished())->count();
        if ($online > 0) {
            throw new ConflictException($translator->trans('menu.error.delete_online', ['nb' => $online], 'menu'));
        }

        $this->getEntityManager()->wrapInTransaction(function () use ($menu) {
            foreach ($menu->getPages()->toArray() as $page) {
                $page->removeMenu($menu);
            }
            $this->removeFromDrafts((int) $menu->getId());
            $this->getEntityManager()->remove($menu);
            $this->getEntityManager()->flush();
        });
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
        /** @var PageDraft[] $drafts */
        $drafts = $this->getRepository(PageDraft::class)->findAll();
        foreach ($drafts as $draft) {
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
