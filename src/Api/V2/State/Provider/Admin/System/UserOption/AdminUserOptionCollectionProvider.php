<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Provider des options de l'utilisateur de la session, dans l'ordre des catégories
 */

namespace App\Api\V2\State\Provider\Admin\System\UserOption;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Resource\Admin\System\UserOption\AdminUserOption;
use App\Api\V2\Security\CurrentUserResolver;
use App\Service\Api\Admin\System\UserOption\ApiAdminUserOptionService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * @implements ProviderInterface<AdminUserOption>
 */
final readonly class AdminUserOptionCollectionProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminUserOptionService $userOptionService,
        private CurrentUserResolver $currentUserResolver,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminUserOption[]
     * @throws ForbiddenException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return $this->userOptionService->getOptions($this->currentUserResolver->requireSession()->getUser());
    }
}
