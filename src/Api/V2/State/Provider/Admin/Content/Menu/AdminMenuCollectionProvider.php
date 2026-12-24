<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider de la collection d'administration des menus
 */

namespace App\Api\V2\State\Provider\Admin\Content\Menu;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\TraversablePaginator;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Filter\MenuPositionFilter;
use App\Api\V2\Mapper\Admin\Content\Menu\AdminMenuMapper;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenu;
use App\Api\V2\Security\AdminPermissionResolver;
use App\Api\V2\State\Provider\Admin\AdminCollectionPaginator;
use App\Api\V2\State\Provider\Admin\AdminCollectionQueryReader;
use App\Service\Api\Admin\Content\Menu\ApiAdminMenuService;

/**
 * @implements ProviderInterface<AdminMenu>
 */
final readonly class AdminMenuCollectionProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminMenuService $menuService,
        private AdminCollectionQueryReader $queryReader,
        private AdminCollectionPaginator $paginator,
        private AdminPermissionResolver $permissionResolver,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return TraversablePaginator<AdminMenu>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): TraversablePaginator
    {
        $query = $this->queryReader->read($operation, $context);
        $mapper = new AdminMenuMapper($this->menuService->getContentLocale(), $this->menuService->getDefaultLocale());
        return $this->paginator->paginate(
            $operation,
            $query,
            $this->menuService->getCollection($query, MenuPositionFilter::getValue($operation)),
            fn(array $row) => $mapper->mapSummary(
                $row[0],
                (int) $row['elementCount'],
                (int) $row['pageCount'],
                $row['authorId'] === null
                    ? null
                    : new AdminAuthor((int) $row['authorId'], (string) $row['authorLogin']),
                $this->permissionResolver->forContent($row[0]),
            ),
        );
    }
}
