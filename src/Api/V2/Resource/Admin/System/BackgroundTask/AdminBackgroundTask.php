<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : tâche en arrière-plan, de sa demande à son résultat
 */

namespace App\Api\V2\Resource\Admin\System\BackgroundTask;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Filter\Admin\BackgroundTaskStatusFilter;
use App\Api\V2\Filter\Admin\BackgroundTaskTypeFilter;
use App\Api\V2\Filter\Admin\SearchFilter;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Provider\Admin\System\BackgroundTask\AdminBackgroundTaskCollectionProvider;
use App\Api\V2\State\Provider\Admin\System\BackgroundTask\AdminBackgroundTaskProvider;
use App\Enum\Admin\Module\CoreModuleId;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskSource;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskStatus;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskType;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminBackgroundTask',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::LOG->value],
        normalizationContext: ['groups' => ['admin_background_task:read']],
        operations: [
            new GetCollection(
                name: 'admin_background_task_get_collection',
                uriTemplate: '/admin/background_tasks',
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les tâches en arrière-plan',
                    description: 'Emails, sauvegardes de la base et purges, de la demande la plus récente à la plus ' .
                        'ancienne.',
                ),
                provider: AdminBackgroundTaskCollectionProvider::class,
                parameters: [
                    SearchFilter::PARAMETER => new QueryParameter(
                        filter: SearchFilter::class,
                        properties: ['label'],
                        description: 'Recherche dans le libellé, sans tenir compte de la casse',
                    ),
                    BackgroundTaskTypeFilter::PARAMETER => new QueryParameter(
                        filter: BackgroundTaskTypeFilter::class,
                        property: 'type',
                        description: 'Nature de la tâche',
                    ),
                    BackgroundTaskStatusFilter::PARAMETER => new QueryParameter(
                        filter: BackgroundTaskStatusFilter::class,
                        property: 'status',
                        description: 'État de la tâche',
                    ),
                ],
            ),
            new Get(
                name: 'admin_background_task_get',
                uriTemplate: '/admin/background_tasks/{id}',
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(summary: 'Une tâche en arrière-plan'),
                provider: AdminBackgroundTaskProvider::class,
            ),
        ],
    ),
]
final class AdminBackgroundTask
{
    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_background_task:read'])]
    public int $id = 0;

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => BackgroundTaskType::class],
        ),
    ]
    #[Groups(['admin_background_task:read'])]
    public string $type = '';

    /**
     * Objet de l'email, nom du fichier ou, pour une purge, nom de la tâche
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_background_task:read'])]
    public string $label = '';

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => BackgroundTaskStatus::class],
        ),
    ]
    #[Groups(['admin_background_task:read'])]
    public string $status = '';

    /**
     * Ce qui a traité la tâche, null tant qu'elle n'a pas commencé
     */
    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => BackgroundTaskSource::class],
        ),
    ]
    #[Groups(['admin_background_task:read'])]
    public ?string $source = null;

    /**
     * Nombre d'essais commencés
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_background_task:read'])]
    public int $attempts = 0;

    /**
     * Message de la dernière erreur, traduit quand elle est connue
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_background_task:read'])]
    public ?string $error = null;

    /**
     * Date de la demande (ISO 8601)
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_background_task:read'])]
    public string $createdAt = '';

    /**
     * Début du dernier essai (ISO 8601)
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_background_task:read'])]
    public ?string $startedAt = null;

    /**
     * Fin du dernier essai (ISO 8601)
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_background_task:read'])]
    public ?string $finishedAt = null;

    /**
     * Durée du dernier essai en secondes, null s'il n'est pas terminé
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_background_task:read'])]
    public ?int $duration = null;
}
