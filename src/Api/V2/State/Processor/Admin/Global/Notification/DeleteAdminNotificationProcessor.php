<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Supprime une notification de l'utilisateur de la session
 */

namespace App\Api\V2\State\Processor\Admin\Global\Notification;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Api\V2\State\Provider\Admin\Global\Notification\AdminNotificationProvider;
use App\Service\Api\Admin\Global\Notification\ApiAdminNotificationService;

/**
 * @extends AbstractAdminProcessor<mixed, null>
 */
final class DeleteAdminNotificationProcessor extends AbstractAdminProcessor
{
    public function __construct(
        private readonly ApiAdminNotificationService $notificationService,
        private readonly AdminNotificationProvider $notificationProvider,
    ) {}

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return null
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): null
    {
        $this->notificationService->delete($this->notificationProvider->find($uriVariables));
        return null;
    }

    /**
     * Notifications de l'utilisateur lui-même : rien dans le journal
     * @return bool
     */
    protected function isLogged(): bool
    {
        return false;
    }
}
