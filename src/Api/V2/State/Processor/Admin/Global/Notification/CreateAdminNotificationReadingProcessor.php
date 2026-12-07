<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Marque lues toutes les notifications de l'utilisateur de la session
 */

namespace App\Api\V2\State\Processor\Admin\Global\Notification;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Resource\Admin\Global\Notification\AdminNotificationReading;
use App\Api\V2\Security\CurrentUserResolver;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Service\Api\Admin\Global\Notification\ApiAdminNotificationService;

/**
 * @extends AbstractAdminProcessor<null, AdminNotificationReading>
 */
final class CreateAdminNotificationReadingProcessor extends AbstractAdminProcessor
{
    public function __construct(
        private readonly ApiAdminNotificationService $notificationService,
        private readonly CurrentUserResolver $userResolver,
    ) {}

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminNotificationReading
     */
    protected function write(
        mixed $data,
        Operation $operation,
        array $uriVariables,
        array $context,
    ): AdminNotificationReading {
        $reading = new AdminNotificationReading();
        $reading->updated = $this->notificationService->markAllRead($this->userResolver->requireSession()->getUser());
        return $reading;
    }

    /**
     * Nombre de notifications modifiées
     * @param mixed $resource
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        return $resource instanceof AdminNotificationReading ? (string) $resource->updated : null;
    }

    /**
     * Action sans élément désigné
     * @param mixed $resource
     * @param array $uriVariables
     * @return string|null
     */
    protected function getLogResourceId(mixed $resource, array $uriVariables): ?string
    {
        return null;
    }
}
