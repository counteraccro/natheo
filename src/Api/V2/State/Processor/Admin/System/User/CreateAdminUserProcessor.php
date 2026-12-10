<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Crée un utilisateur et lui envoie le lien pour choisir son mot de passe
 */

namespace App\Api\V2\State\Processor\Admin\System\User;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\System\User\CreateUserInput;
use App\Api\V2\Resource\Admin\System\User\AdminUser;
use App\Enum\Admin\System\User\Role;

final class CreateAdminUserProcessor extends AbstractAdminUserProcessor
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
        $user = $this->userService->create(
            $this->requireCurrentUser(),
            $data->email,
            $data->login,
            $data->firstname,
            $data->lastname,
            Role::tryFromSlug($data->role) ?? Role::USER,
        );
        return $this->userProvider->map($user);
    }
}
