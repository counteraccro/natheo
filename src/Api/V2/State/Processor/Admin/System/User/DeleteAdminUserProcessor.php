<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Anonymise ou supprime un utilisateur selon les options du site
 */

namespace App\Api\V2\State\Processor\Admin\System\User;

use ApiPlatform\Metadata\Operation;
use App\Enum\Admin\System\User\UserLogAction;
use App\Service\Api\Admin\System\User\ApiAdminUserService;

final class DeleteAdminUserProcessor extends AbstractAdminUserProcessor
{
    /**
     * Mode appliqué par la dernière écriture
     * @var string|null
     */
    private ?string $mode = null;

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return null
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): null
    {
        $user = $this->userProvider->find((int) ($uriVariables['id'] ?? 0));
        // Suppression fermée : 409 rendu par delete(), plus précis qu'un 403 sur permissions.delete
        if (!$this->getPermissions($user)->edit) {
            throw $this->forbidden();
        }
        $this->mode = $this->userService->delete($user);
        return null;
    }

    /**
     * @param Operation $operation
     * @param mixed $data
     * @return string
     */
    protected function getLogAction(Operation $operation, mixed $data): string
    {
        if ($this->mode === ApiAdminUserService::DELETION_ANONYMIZE) {
            return UserLogAction::ANONYMIZE->value;
        }
        return parent::getLogAction($operation, $data);
    }
}
