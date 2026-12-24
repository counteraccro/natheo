<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider de la collection d'administration des utilisateurs
 */

namespace App\Api\V2\State\Provider\Admin\System\User;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\TraversablePaginator;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Filter\Admin\RoleFilter;
use App\Api\V2\Mapper\Admin\System\User\AdminUserMapper;
use App\Api\V2\Resource\Admin\System\User\AdminUser;
use App\Api\V2\Security\CurrentUserResolver;
use App\Api\V2\State\Provider\Admin\AdminCollectionPaginator;
use App\Api\V2\State\Provider\Admin\AdminCollectionQueryReader;
use App\Enum\Admin\System\User\Role;
use App\Service\Api\Admin\System\User\ApiAdminUserService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;

final readonly class AdminUserCollectionProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminUserService $userService,
        private AdminCollectionQueryReader $queryReader,
        private AdminCollectionPaginator $paginator,
        private CurrentUserResolver $currentUserResolver,
        private RequestStack $requestStack,
        #[Autowire(param: 'app.path.avatar')] private string $avatarPath,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return TraversablePaginator<AdminUser>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): TraversablePaginator
    {
        $query = $this->queryReader->read($operation, $context);
        $mapper = new AdminUserMapper(
            $this->avatarPath,
            (string) $this->requestStack->getCurrentRequest()?->getBasePath(),
        );
        $currentUser = $this->currentUserResolver->getUser();
        return $this->paginator->paginate(
            $operation,
            $query,
            $this->userService->getCollection($query, RoleFilter::getValue($operation)),
            fn(array $row) => $mapper->mapSummary(
                $row,
                $this->userService->toLastLoginAt($row['lastLoginAt']),
                $this->userService->getPermissions(
                    $currentUser,
                    (int) $row['id'],
                    (bool) $row['founder'],
                    (bool) $row['anonymous'],
                    (bool) $row['disabled'],
                    Role::highest((array) $row['roles']),
                ),
            ),
        );
    }
}
