<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Marque une notification de l'utilisateur de la session lue ou non lue
 */

namespace App\Api\V2\State\Processor\Admin\Global\Notification;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\Global\Notification\UpdateNotificationInput;
use App\Api\V2\Resource\Admin\Global\Notification\AdminNotification;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Api\V2\State\Provider\Admin\Global\Notification\AdminNotificationProvider;
use App\Service\Api\Admin\Global\Notification\ApiAdminNotificationService;

/**
 * @extends AbstractAdminProcessor<UpdateNotificationInput, AdminNotification>
 */
final class UpdateAdminNotificationProcessor extends AbstractAdminProcessor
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
     * @return AdminNotification
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminNotification
    {
        $notification = $this->notificationProvider->find($uriVariables);
        $this->notificationService->setRead($notification, (bool) $data->read);
        return $this->notificationProvider->map($notification);
    }

    /**
     * État enregistré
     * @param mixed $resource
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        return $resource instanceof AdminNotification ? ($resource->read ? 'read' : 'unread') : null;
    }
}
