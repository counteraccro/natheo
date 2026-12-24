<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.2
 * Service pour l'API Page
 */

namespace App\Service\Api\Content\Page;

use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageStatistique;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageStatistics;
use App\Repository\Admin\Content\Menu\MenuRepository;
use App\Repository\Admin\Content\Page\PageRepository;
use App\Security\Voter\ContentVoter;
use App\Service\Api\AppApiService;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiPageService extends AppApiService
{
    /**
     * Retourne les menus affichés sur une page, dans l'ordre d'affichage : ceux de la page puis les menus par défaut
     * des positions libres (pas de menu gauche par défaut si la page a un menu droit, et inversement)
     * @param Page $page
     * @return Menu[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getMenusForPage(Page $page): array
    {
        $menus = [];
        $usedPositions = [];
        foreach ($page->getMenus() as $menu) {
            if ($menu->isDisabled()) {
                continue;
            }
            $menus[] = $menu;
            $usedPositions[$menu->getPosition()] = true;
        }

        $sides = [MenuPosition::POSITION_LEFT->value, MenuPosition::POSITION_RIGHT->value];
        $hasSideMenu = isset($usedPositions[$sides[0]]) || isset($usedPositions[$sides[1]]);

        /** @var MenuRepository $menuRepo */
        $menuRepo = $this->getRepository(Menu::class);
        $defaults = [];
        foreach ($menuRepo->findActiveDefaults() as $default) {
            $defaults[$default->getPosition()] = $default;
        }
        foreach ($defaults as $position => $default) {
            if (isset($usedPositions[$position]) || ($hasSideMenu && in_array($position, $sides, true))) {
                continue;
            }
            $menus[] = $default;
        }
        return $menus;
    }

    /**
     * Incrémente le compteur de lectures d'une page
     * @param Page $page
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function incrementReadCount(Page $page): void
    {
        $pageStatistiqueNbPageRead = $page->getPageStatistiqueByKey(PageStatistics::NB_READ->value);
        if ($pageStatistiqueNbPageRead === null) {
            $pageStatistiqueNbPageRead = (new PageStatistique())->setKey(PageStatistics::NB_READ->value)->setValue('1');
            $page->addPageStatistique($pageStatistiqueNbPageRead);
            $this->save($pageStatistiqueNbPageRead);
            return;
        }

        // Valeur relue sous verrou : deux lectures simultanées ne se perdent pas
        $this->getEntityManager()->wrapInTransaction(function (EntityManagerInterface $entityManager) use (
            $pageStatistiqueNbPageRead,
        ): void {
            $entityManager->refresh($pageStatistiqueNbPageRead, LockMode::PESSIMISTIC_WRITE);
            $pageStatistiqueNbPageRead->setValue(strval((int) $pageStatistiqueNbPageRead->getValue() + 1));
        });
    }

    /**
     * Retourne une page publiée et active en fonction de son id
     * @param int $id
     * @return Page|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findPublishedPage(int $id): ?Page
    {
        /** @var Page|null $page */
        $page = $this->findOneById(Page::class, $id);
        return $this->isPageVisible($page) ? $page : null;
    }

    /**
     * Retourne une page publiée et active en fonction de son slug, la page d'accueil si le slug est vide
     * @param string $slug
     * @param string $locale
     * @return Page|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findPublishedPageBySlug(string $slug, string $locale): ?Page
    {
        return $this->getPageBySlug($slug, $locale);
    }

    /**
     * Retourne la page désignée par son slug (la page d'accueil si le slug est vide), publiée ou brouillon,
     * si l'utilisateur peut la modifier ; null sinon
     * @param string $slug
     * @param string $locale
     * @param User $user
     * @return Page|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findEditablePageBySlug(string $slug, string $locale, User $user): ?Page
    {
        $page = $this->getPageBySlug($slug, $locale, $user);
        if ($page === null || !$this->getSecurity()->isGrantedForUser($user, ContentVoter::EDIT, $page)) {
            return null;
        }
        return $page;
    }

    /**
     * Retourne la page à prévisualiser : son brouillon si demandé et existant, la page elle-même si elle n'est
     * pas publiée ; null quand la page publiée s'affiche normalement. Une copie de travail doit être libérée
     * par releasePreviewPage()
     * @param Page $page
     * @param bool $withDraft
     * @return Page|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getPreviewPageOf(Page $page, bool $withDraft): ?Page
    {
        $draft = $withDraft ? $this->getPageDraftService()->getPreviewPage($page) : null;
        if ($draft !== null) {
            return $draft;
        }
        return $page->isPublished() ? null : $page;
    }

    /**
     * Libère la copie de travail renvoyée par getPreviewPageOf()
     * @param Page $preview
     * @param Page $page
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function releasePreviewPage(Page $preview, Page $page): void
    {
        if ($preview !== $page) {
            $this->getPageDraftService()->releaseWorkingCopy($preview);
        }
    }

    /**
     * Retourne les pages publiées, filtrées par catégorie, tag actif, slug ou page d'accueil.
     * Le slug désigne au plus une page, en priorité celle dont le slug est celui de $locale
     * @param int $page
     * @param int $limit
     * @param string $locale
     * @param PageCategory|null $category
     * @param int|null $tagId
     * @param string|null $slug
     * @param bool|null $landing
     * @return Paginator
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findPublishedPages(
        int $page,
        int $limit,
        string $locale,
        ?PageCategory $category = null,
        ?int $tagId = null,
        ?string $slug = null,
        ?bool $landing = null,
    ): Paginator {
        $pageId = null;
        if ($slug !== null) {
            // Slug inconnu : id 0, aucune page
            $pageId = $slug === '' ? 0 : $this->getPageBySlug($slug, $locale)?->getId() ?? 0;
        }

        /** @var PageRepository $pageRepository */
        $pageRepository = $this->getRepository(Page::class);
        return $pageRepository->getPublishedPagesPaginate($page, $limit, $category, $tagId, $pageId, $landing);
    }

    /**
     * Retourne une page en fonction du slug, en priorité celle dont le slug est celui de $locale
     * @param string $slug
     * @param string $locale
     * @param User|null $user
     * @return Page|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getPageBySlug(string $slug, string $locale, ?User $user = null): ?Page
    {
        /** @var PageRepository $repository */
        $repository = $this->getRepository(Page::class);
        return $repository->getBySlug($slug, $this->getAllowedPageStatus($user), $locale);
    }
}
