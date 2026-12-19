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
use App\Api\V2\Mapper\Admin\System\Account\AdminAccountMapper;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\System\Account\AdminAccount;
use App\Api\V2\Security\CurrentUserResolver;
use App\Entity\Admin\System\User;
use App\Service\Api\Admin\System\User\ApiAdminAccountService;
use App\Service\Api\Admin\System\User\ApiAdminUserService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class AdminAccountProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminAccountService $accountService,
        private ApiAdminUserService $userService,
        private CurrentUserResolver $currentUserResolver,
        private RequestStack $requestStack,
        private TranslatorInterface $translator,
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
        return $this->currentUserResolver->getUser() ??
            throw new ForbiddenException($this->translator->trans('user.error.forbidden', domain: 'user'));
    }

    /**
     * Ressource du compte, partagée avec les processors
     * @param User $user
     * @return AdminAccount
     */
    public function map(User $user): AdminAccount
    {
        $canClose = $this->accountService->canClose($user);
        $mapper = new AdminAccountMapper(
            $this->avatarPath,
            (string) $this->requestStack->getCurrentRequest()?->getBasePath(),
        );
        return $mapper->map(
            $user,
            $this->userService->getLastLoginAt($user),
            new Permissions(true, $canClose, $canClose && $this->userService->getDeletionMode() !== null),
        );
    }
}
