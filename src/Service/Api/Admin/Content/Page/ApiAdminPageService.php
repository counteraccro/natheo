<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture des pages par l'API d'administration
 */

namespace App\Service\Api\Admin\Content\Page;

use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageTranslation;
use App\Repository\Admin\Content\Menu\MenuRepository;
use App\Repository\Admin\Content\Page\PageRepository;
use App\Repository\Admin\Content\Page\PageTranslationRepository;
use App\Service\Api\AppApiService;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiAdminPageService extends AppApiService
{
    /**
     * @param int $id
     * @return Page|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function find(int $id): ?Page
    {
        /** @var Page|null $page */
        $page = $this->getRepository(Page::class)->find($id);
        return $page;
    }

    /**
     * Page de la collection d'administration dans la langue de contenu (voir PageRepository::getAdminCollection())
     * @param AdminCollectionQuery $query
     * @return Paginator
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getCollection(AdminCollectionQuery $query): Paginator
    {
        /** @var PageRepository $repository */
        $repository = $this->getRepository(Page::class);
        return $repository->getAdminCollection($query, $this->getContentLocale(), $this->getDefaultLocale());
    }

    /**
     * Titre et slug par langue des pages $ids, indexés par page puis par langue
     * @param int[] $ids
     * @return array<int, array<string, array{title: string, slug: string}>>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getTranslations(array $ids): array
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
     * Menus affichés par les pages $ids, indexés par page
     * @param int[] $ids
     * @return array<int, list<array{id: int, name: string, position: int}>>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getMenus(array $ids): array
    {
        /** @var MenuRepository $repository */
        $repository = $this->getRepository(Menu::class);
        $menus = [];
        foreach ($repository->findSummariesByPages($ids) as $row) {
            $menus[(int) $row['pageId']][] = [
                'id' => (int) $row['id'],
                'name' => (string) $row['name'],
                'position' => (int) $row['position'],
            ];
        }
        return $menus;
    }
}
