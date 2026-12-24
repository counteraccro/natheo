<?php

declare(strict_types=1);
/**
 * Collection des requêtes du gestionnaire SQL
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\State\Provider\Admin\Tools\SqlQuery;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\TraversablePaginator;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Mapper\Admin\Tools\SqlQuery\AdminSqlQueryMapper;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Resource\Admin\Tools\SqlQuery\AdminSqlQuery;
use App\Api\V2\Security\AdminPermissionResolver;
use App\Api\V2\State\Provider\Admin\AdminCollectionPaginator;
use App\Api\V2\State\Provider\Admin\AdminCollectionQueryReader;
use App\Service\Api\Admin\Tools\SqlQuery\ApiAdminSqlQueryService;

/**
 * @implements ProviderInterface<AdminSqlQuery>
 */
final readonly class AdminSqlQueryCollectionProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminSqlQueryService $sqlQueryService,
        private AdminCollectionQueryReader $queryReader,
        private AdminCollectionPaginator $paginator,
        private AdminPermissionResolver $permissionResolver,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return TraversablePaginator<AdminSqlQuery>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): TraversablePaginator
    {
        $query = $this->queryReader->read($operation, $context);
        $mapper = new AdminSqlQueryMapper();
        return $this->paginator->paginate(
            $operation,
            $query,
            $this->sqlQueryService->getCollection($query),
            fn(array $row) => $mapper->mapSummary(
                $row[0],
                $row['authorId'] === null
                    ? null
                    : new AdminAuthor((int) $row['authorId'], (string) $row['authorLogin']),
                $this->permissionResolver->forContent($row[0]),
            ),
        );
    }
}
