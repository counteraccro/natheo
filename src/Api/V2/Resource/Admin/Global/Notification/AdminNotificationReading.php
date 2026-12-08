<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : toutes les notifications de l'utilisateur de la session marquées lues
 */

namespace App\Api\V2\Resource\Admin\Global\Notification;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Processor\Admin\Global\Notification\CreateAdminNotificationReadingProcessor;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminNotificationReading',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::NOTIFICATION->value],
        normalizationContext: ['groups' => ['admin_notification_reading:read']],
        operations: [
            new Post(
                name: 'admin_notification_reading_post',
                uriTemplate: '/admin/notification_readings',
                status: 200,
                errors: [],
                openapi: new OpenApiOperation(
                    summary: 'Marque lues toutes les notifications',
                    description: 'Notifications de l\'utilisateur de la session, corps vide. Répond avec le nombre ' .
                        'de notifications modifiées.',
                ),
                input: false,
                processor: CreateAdminNotificationReadingProcessor::class,
            ),
            new NotExposed(uriTemplate: '/admin/notification_readings/{id}'),
        ],
    ),
]
final class AdminNotificationReading
{
    #[ApiProperty(identifier: true)]
    public int $id = 0;

    /**
     * Notifications passées de non lues à lues
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_notification_reading:read'])]
    public int $updated = 0;
}
