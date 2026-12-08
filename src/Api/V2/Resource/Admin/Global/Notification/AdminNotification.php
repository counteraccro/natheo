<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : notification de l'utilisateur de la session
 */

namespace App\Api\V2\Resource\Admin\Global\Notification;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Filter\Admin\BooleanFilter;
use App\Api\V2\Input\Admin\Global\Notification\UpdateNotificationInput;
use App\Api\V2\Metadata\AcceptLanguageParameter;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Global\Notification\AdminNotificationLink;
use App\Api\V2\State\Processor\Admin\Global\Notification\DeleteAdminNotificationProcessor;
use App\Api\V2\State\Processor\Admin\Global\Notification\UpdateAdminNotificationProcessor;
use App\Api\V2\State\Provider\Admin\Global\Notification\AdminNotificationCollectionProvider;
use App\Api\V2\State\Provider\Admin\Global\Notification\AdminNotificationProvider;
use App\Enum\Admin\Global\Notification\NotificationCategory;
use App\Enum\Admin\Global\Notification\NotificationLevel;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminNotification',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::NOTIFICATION->value],
        normalizationContext: ['groups' => ['admin_notification:read', AdminNotificationLink::GROUP]],
        operations: [
            new GetCollection(
                name: 'admin_notification_get_collection',
                uriTemplate: '/admin/notifications',
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les notifications',
                    description: 'Notifications de l\'utilisateur de la session, de la plus récente à la plus ' .
                        'ancienne, textes traduits dans la langue de l\'interface. Les notifications lues depuis plus ' .
                        'de jours que l\'option de purge sont supprimées avant la lecture.',
                ),
                provider: AdminNotificationCollectionProvider::class,
                parameters: [
                    AdminNotification::READ_PARAMETER => new QueryParameter(
                        filter: BooleanFilter::class,
                        property: 'read',
                        description: 'Notifications lues (true) ou non lues (false), toutes sans le paramètre',
                    ),
                    new AcceptLanguageParameter(),
                ],
            ),
            new Get(
                name: 'admin_notification_get',
                uriTemplate: '/admin/notifications/{id}',
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(
                    summary: 'Une notification',
                    description: '404 pour la notification d\'un autre utilisateur.',
                ),
                provider: AdminNotificationProvider::class,
                parameters: [new AcceptLanguageParameter()],
            ),
            new Patch(
                name: 'admin_notification_patch',
                uriTemplate: '/admin/notifications/{id}',
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Marque une notification lue ou non lue',
                    description: '404 pour la notification d\'un autre utilisateur.',
                ),
                input: UpdateNotificationInput::class,
                provider: AdminNotificationProvider::class,
                processor: UpdateAdminNotificationProcessor::class,
                parameters: [new AcceptLanguageParameter()],
            ),
            new Delete(
                name: 'admin_notification_delete',
                uriTemplate: '/admin/notifications/{id}',
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(
                    summary: 'Supprime une notification',
                    description: '404 pour la notification d\'un autre utilisateur.',
                ),
                provider: AdminNotificationProvider::class,
                processor: DeleteAdminNotificationProcessor::class,
            ),
        ],
    ),
]
final class AdminNotification
{
    /**
     * Paramètre du filtre lu / non lu
     * @var string
     */
    public const string READ_PARAMETER = 'read';

    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_notification:read'])]
    public int $id = 0;

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => NotificationLevel::class],
        ),
    ]
    #[Groups(['admin_notification:read'])]
    public string $level = '';

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => NotificationCategory::class],
        ),
    ]
    #[Groups(['admin_notification:read'])]
    public string $category = '';

    #[ApiProperty(required: true)]
    #[Groups(['admin_notification:read'])]
    public string $title = '';

    /**
     * Texte simple, sans HTML
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_notification:read'])]
    public string $text = '';

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_notification:read'])]
    public ?AdminNotificationLink $link = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_notification:read'])]
    public bool $read = false;

    #[ApiProperty(required: true)]
    #[Groups(['admin_notification:read'])]
    public ?string $createdAt = null;
}
