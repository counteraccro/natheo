<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Modifie le profil de l'utilisateur de la session, ou désactive son compte
 */

namespace App\Api\V2\State\Processor\Admin\System\Account;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\System\Account\UpdateAccountInput;
use App\Api\V2\Resource\Admin\System\Account\AdminAccount;

final class UpdateAdminAccountProcessor extends AbstractAdminAccountProcessor
{
    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminAccount
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminAccount
    {
        /** @var UpdateAccountInput $data */
        $user = $this->accountProvider->requireUser();
        if ($data->disabled === true) {
            $this->accountService->disable($user);
        } else {
            $this->accountService->update($user, $data->login, $data->firstname, $data->lastname, $data->description);
        }
        return $this->accountProvider->map($user);
    }
}
