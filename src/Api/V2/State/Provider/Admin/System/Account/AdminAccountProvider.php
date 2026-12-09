<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider du compte de l'utilisateur de la session
 */

namespace App\Api\V2\State\Provider\Admin\System\Account;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\System\Account\AdminAccount;
use App\Api\V2\Security\CurrentUserResolver;
use App\Entity\Admin\System\User;
use App\Enum\Admin\System\User\Role;
use App\Service\Api\Admin\System\User\ApiAdminAccountService;
use App\Service\Api\Admin\System\User\ApiAdminUserService;
use App\Service\Global\User\AvatarUrl;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;

final readonly class AdminAccountProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminAccountService $accountService,
        private ApiAdminUserService $userService,
        private CurrentUserResolver $currentUserResolver,
        private RequestStack $requestStack,
        #[Autowire(param: 'app.path.avatar')] private string $avatarPath,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminAccount
     * @throws ForbiddenException sans utilisateur
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminAccount
    {
        return $this->map($this->requireUser());
    }

    /**
     * Utilisateur de la session
     * @return User
     * @throws ForbiddenException sans utilisateur
     */
    public function requireUser(): User
    {
        return $this->currentUserResolver->getUser() ?? throw new ForbiddenException();
    }

    /**
     * Ressource du compte, partagée avec les processors
     * @param User $user
     * @return AdminAccount
     */
    public function map(User $user): AdminAccount
    {
        $canClose = $this->accountService->canClose($user);
        $resource = new AdminAccount();
        $resource->id = (int) $user->getId();
        $resource->email = (string) $user->getEmail();
        $resource->login = (string) $user->getLogin();
        $resource->firstname = $user->getFirstname();
        $resource->lastname = $user->getLastname();
        $resource->description = $user->getDescription();
        $resource->role = (Role::highest($user->getRoles()) ?? Role::USER)->getSlug();
        $resource->founder = (bool) $user->isFounder();
        $resource->avatar = AvatarUrl::file(
            $user->getAvatar(),
            $this->avatarPath,
            (string) $this->requestStack->getCurrentRequest()?->getBasePath(),
        );
        $resource->lastLoginAt = $this->userService->getLastLoginAt($user)?->format(\DateTimeInterface::ATOM);
        $resource->createdAt = $user->getCreatedAt()?->format(\DateTimeInterface::ATOM);
        $resource->updatedAt = $user->getUpdateAt()?->format(\DateTimeInterface::ATOM);
        $resource->permissions = new Permissions(
            true,
            $canClose,
            $canClose && $this->userService->getDeletionMode() !== null,
        );
        return $resource;
    }
}
