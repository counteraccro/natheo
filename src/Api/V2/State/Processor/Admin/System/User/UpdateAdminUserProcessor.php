<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Modifie un utilisateur que l'utilisateur de la session peut gérer
 */

namespace App\Api\V2\State\Processor\Admin\System\User;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\System\User\UpdateUserInput;
use App\Api\V2\Resource\Admin\System\User\AdminUser;
use App\Enum\Admin\System\User\Role;

final class UpdateAdminUserProcessor extends AbstractAdminUserProcessor
{
    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminUser
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminUser
    {
        $user = $this->userProvider->find((int) ($uriVariables['id'] ?? 0));
        if (!$this->getPermissions($user)->edit) {
            throw $this->forbidden();
        }
        $user = $this->userService->update(
            $user,
            $data->email,
            $data->login,
            $data->firstname,
            $data->lastname,
            Role::tryFromSlug($data->role),
            $data->disabled,
            $this->requireCurrentUser(),
        );
        return $this->userProvider->map($user);
    }
}
