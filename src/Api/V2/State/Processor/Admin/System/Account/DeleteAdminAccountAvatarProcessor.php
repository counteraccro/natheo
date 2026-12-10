<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Retire l'avatar de l'utilisateur de la session
 */

namespace App\Api\V2\State\Processor\Admin\System\Account;

use ApiPlatform\Metadata\Operation;

final class DeleteAdminAccountAvatarProcessor extends AbstractAdminAccountProcessor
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
        $this->accountService->removeAvatar($this->accountProvider->requireUser());
        return null;
    }
}
