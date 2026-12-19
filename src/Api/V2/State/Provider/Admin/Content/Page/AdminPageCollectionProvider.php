<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider de la collection d'administration des pages
 */

namespace App\Api\V2\State\Provider\Admin\Content\Page;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\TraversablePaginator;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Filter\Admin\PageSlugFilter;
use App\Api\V2\Filter\Admin\PageStatusFilter;
use App\Api\V2\Filter\Admin\PageValidationFilter;
use App\Api\V2\Mapper\Admin\Content\Page\AdminPageMapper;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Api\V2\Security\AdminPermissionResolver;
use App\Api\V2\State\Provider\Admin\AdminCollectionPaginator;
use App\Api\V2\State\Provider\Admin\AdminCollectionQueryReader;
use App\Service\Api\Admin\Content\Menu\ApiAdminMenuService;
use App\Service\Api\Admin\Content\Page\ApiAdminPageService;

/**
 * @implements ProviderInterface<AdminPage>
 */
final readonly class AdminPageCollectionProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminPageService $pageService,
        private AdminCollectionQueryReader $queryReader,
        private AdminCollectionPaginator $paginator,
        private AdminPermissionResolver $permissionResolver,
        private ApiAdminMenuService $menuService,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return TraversablePaginator<AdminPage>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): TraversablePaginator
    {
        $query = $this->queryReader->read($operation, $context);
        $mapper = new AdminPageMapper($this->pageService->getLocales());
        $locker = $this->menuService->getPageMenuLocker();
        $translations = [];
        $menus = [];
        $tags = [];
        return $this->paginator->paginate(
            $operation,
            $query,
            $this->pageService->getCollection(
                $query,
                PageStatusFilter::getValue($operation),
                PageValidationFilter::getValue($operation),
                PageSlugFilter::getValue($operation),
            ),
            function (array $row) use ($mapper, $locker, &$translations, &$menus, &$tags) {
                $id = (int) $row[0]->getId();
                $permissions = $this->permissionResolver->forContent($row[0]);
                return $mapper->mapSummary(
                    $row[0],
                    $row,
                    $translations[$id] ?? [],
                    $menus[$id] ?? [],
                    $tags[$id] ?? [],
                    $permissions,
                    $locker($row[0], $permissions->edit)?->getSlug(),
                );
            },
            function (array $rows) use (&$translations, &$menus, &$tags): void {
                $ids = array_map(fn(array $row) => (int) $row[0]->getId(), $rows);
                $translations = $this->pageService->getTranslations($ids);
                $menus = $this->pageService->getMenus($ids);
                $tags = $this->pageService->getTags($ids);
            },
        );
    }
}
