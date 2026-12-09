<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Change le mot de passe de l'utilisateur de la session, qui garde la session de la requête
 */

namespace App\Api\V2\State\Processor\Admin\System\Account;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\System\Account\UpdateAccountPasswordInput;

final class UpdateAdminAccountPasswordProcessor extends AbstractAdminAccountProcessor
{
    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return null
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): null
    {
        /** @var UpdateAccountPasswordInput $data */
        $this->accountService->changePassword($this->accountProvider->requireUser(), $data->password);
        return null;
    }
}
