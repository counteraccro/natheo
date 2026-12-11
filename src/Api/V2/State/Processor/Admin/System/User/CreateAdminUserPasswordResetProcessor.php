<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Envoie à un utilisateur le lien pour choisir un nouveau mot de passe
 */

namespace App\Api\V2\State\Processor\Admin\System\User;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\System\User\CreateUserPasswordResetInput;
use App\Api\V2\Resource\Admin\System\User\AdminUserPasswordReset;
use App\Enum\Admin\System\User\UserLogAction;

final class CreateAdminUserPasswordResetProcessor extends AbstractAdminUserProcessor
{
    /**
     * Login du compte, pour le journal
     * @var string|null
     */
    private ?string $login = null;

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminUserPasswordReset
     */
    protected function write(
        mixed $data,
        Operation $operation,
        array $uriVariables,
        array $context,
    ): AdminUserPasswordReset {
        /** @var CreateUserPasswordResetInput $data */
        $user = $this->userProvider->find((int) $data->user?->id);
        if (!$this->getPermissions($user)->resetPassword) {
            throw $this->forbidden();
        }
        $this->login = $user->getLogin();

        $reset = new AdminUserPasswordReset();
        $reset->user = (int) $user->getId();
        $reset->mailSent = $this->userService->resetPassword($user, $this->requireCurrentUser());
        return $reset;
    }

    /**
     * @param Operation $operation
     * @param mixed $data
     * @return string
     */
    protected function getLogAction(Operation $operation, mixed $data): string
    {
        return UserLogAction::RESET_PASSWORD->value;
    }

    /**
     * @param mixed $resource
     * @param array $uriVariables
     * @return string|null
     */
    protected function getLogResourceId(mixed $resource, array $uriVariables): ?string
    {
        return $resource instanceof AdminUserPasswordReset ? (string) $resource->user : null;
    }

    /**
     * @param mixed $resource
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        return $this->login;
    }
}
