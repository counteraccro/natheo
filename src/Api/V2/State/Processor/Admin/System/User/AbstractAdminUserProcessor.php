<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Base des processors des utilisateurs : compte lu, droits de l'utilisateur de la session, login dans le journal
 */

namespace App\Api\V2\State\Processor\Admin\System\User;

use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Output\Admin\System\User\AdminUserPermissions;
use App\Api\V2\Resource\Admin\System\User\AdminUser;
use App\Api\V2\Security\CurrentUserResolver;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Api\V2\State\Provider\Admin\System\User\AdminUserProvider;
use App\Entity\Admin\System\User;
use App\Service\Api\Admin\System\User\ApiAdminUserService;
use Symfony\Contracts\Translation\TranslatorInterface;

abstract class AbstractAdminUserProcessor extends AbstractAdminProcessor
{
    public function __construct(
        protected readonly ApiAdminUserService $userService,
        protected readonly AdminUserProvider $userProvider,
        protected readonly CurrentUserResolver $userResolver,
        private readonly TranslatorInterface $translator,
    ) {}

    /**
     * Utilisateur de la session
     * @return User
     * @throws ForbiddenException sans utilisateur
     */
    protected function requireCurrentUser(): User
    {
        return $this->userResolver->getUser() ?? throw $this->forbidden();
    }

    /**
     * Droits de l'utilisateur de la session sur le compte
     * @param User $user
     * @return AdminUserPermissions
     */
    protected function getPermissions(User $user): AdminUserPermissions
    {
        return $this->userService->getUserPermissions($this->userResolver->getUser(), $user);
    }

    /**
     * @return ForbiddenException
     */
    protected function forbidden(): ForbiddenException
    {
        return new ForbiddenException($this->translator->trans('user.error.forbidden', domain: 'user'));
    }

    /**
     * @param mixed $resource
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        return $resource instanceof AdminUser ? $resource->login : null;
    }
}
