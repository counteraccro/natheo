<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Remplace l'avatar de l'utilisateur de la session
 */

namespace App\Api\V2\State\Processor\Admin\System\Account;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\System\Account\CreateAccountAvatarInput;
use App\Api\V2\Resource\Admin\System\Account\AdminAccountAvatar;

final class CreateAdminAccountAvatarProcessor extends AbstractAdminAccountProcessor
{
    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminAccountAvatar
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminAccountAvatar
    {
        /** @var CreateAccountAvatarInput $data */
        $user = $this->accountService->replaceAvatar($this->accountProvider->requireUser(), $data->file);
        $avatar = new AdminAccountAvatar();
        $avatar->avatar = $this->accountProvider->map($user)->avatar;
        return $avatar;
    }
}
