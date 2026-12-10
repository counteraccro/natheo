<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider de la collection d'administration des tokens d'API
 */

namespace App\Api\V2\State\Provider\Admin\System\ApiToken;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\TraversablePaginator;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Filter\Admin\ApiTokenScopeFilter;
use App\Api\V2\Mapper\Admin\System\ApiToken\AdminApiTokenMapper;
use App\Api\V2\Resource\Admin\System\ApiToken\AdminApiToken;
use App\Api\V2\Security\AdminPermissionResolver;
use App\Api\V2\State\Provider\Admin\AdminCollectionPaginator;
use App\Api\V2\State\Provider\Admin\AdminCollectionQueryReader;
use App\Enum\Admin\System\ApiToken\ApiTokenScope;
use App\Service\Api\Admin\System\ApiToken\ApiAdminApiTokenService;

final readonly class AdminApiTokenCollectionProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminApiTokenService $apiTokenService,
        private AdminCollectionQueryReader $queryReader,
        private AdminCollectionPaginator $paginator,
        private AdminPermissionResolver $permissionResolver,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return TraversablePaginator<AdminApiToken>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): TraversablePaginator
    {
        $query = $this->queryReader->read($operation, $context);
        $mapper = new AdminApiTokenMapper();
        $permissions = $this->permissionResolver->forModuleItem();
        return $this->paginator->paginate(
            $operation,
            $query,
            $this->apiTokenService->getCollection($query, ApiTokenScopeFilter::getValue($operation)),
            fn(array $row) => $mapper->mapSummary(
                $row,
                $this->apiTokenService->getRole(
                    $row['scope'] instanceof ApiTokenScope
                        ? $row['scope']
                        : ApiTokenScope::from((string) $row['scope']),
                    (array) $row['roles'],
                ),
                $permissions,
            ),
        );
    }
}
