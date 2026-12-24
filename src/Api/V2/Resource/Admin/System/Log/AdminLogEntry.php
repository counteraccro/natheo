<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : ligne d'un fichier de log
 */

namespace App\Api\V2\Resource\Admin\System\Log;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Filter\Admin\LogLevelGroupFilter;
use App\Api\V2\Filter\Admin\SearchFilter;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Provider\Admin\System\Log\AdminLogEntryCollectionProvider;
use App\Enum\Admin\Module\CoreModuleId;
use App\Enum\Admin\System\Log\LogLevel;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminLogEntry',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::LOG->value],
        normalizationContext: ['groups' => ['admin_log_entry:read']],
        operations: [
            new GetCollection(
                name: 'admin_log_entry_get_collection',
                uriTemplate: '/admin/log_files/{fileId}/entries',
                uriVariables: [
                    'fileId' => new Link(
                        fromClass: AdminLogEntry::class,
                        identifiers: ['fileId'],
                        compositeIdentifier: false,
                    ),
                ],
                requirements: ['fileId' => '[A-Za-z0-9_-]+'],
                errors: [NotFoundException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les lignes d\'un fichier de log, plus récentes d\'abord',
                    description: 'Une ligne qui n\'est pas du JSON de Monolog est rendue telle quelle dans ' .
                        'message, sans date ni niveau.',
                ),
                provider: AdminLogEntryCollectionProvider::class,
                parameters: [
                    LogLevelGroupFilter::PARAMETER => new QueryParameter(
                        filter: LogLevelGroupFilter::class,
                        property: 'level',
                        description: 'Groupe de niveaux : error (urgence à erreur), warning, info (notice et ' .
                            'info), debug',
                    ),
                    SearchFilter::PARAMETER => new QueryParameter(
                        filter: SearchFilter::class,
                        properties: ['message', 'context', 'extra'],
                        description: 'Recherche sans tenir compte de la casse dans le message, le contexte et ' .
                            'les données ajoutées',
                    ),
                ],
            ),
            new NotExposed(
                uriTemplate: '/admin/log_files/{fileId}/entries/{line}',
                uriVariables: [
                    'fileId' => new Link(
                        fromClass: AdminLogEntry::class,
                        identifiers: ['fileId'],
                        compositeIdentifier: false,
                    ),
                    'line' => new Link(
                        fromClass: AdminLogEntry::class,
                        identifiers: ['line'],
                        compositeIdentifier: false,
                    ),
                ],
            ),
        ],
    ),
]
final class AdminLogEntry
{
    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_log_entry:read'])]
    public string $fileId = '';

    /**
     * Numéro de la ligne dans le fichier, lignes vides exclues
     */
    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_log_entry:read'])]
    public int $line = 0;

    #[ApiProperty(required: true)]
    #[Groups(['admin_log_entry:read'])]
    public ?string $datetime = null;

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => LogLevel::class],
        ),
    ]
    #[Groups(['admin_log_entry:read'])]
    public ?string $level = null;

    /**
     * Canal Monolog de la ligne (request, doctrine, security…)
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_log_entry:read'])]
    public ?string $channel = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_log_entry:read'])]
    public string $message = '';

    /**
     * Contexte de la ligne en JSON indenté, null s'il est vide
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_log_entry:read'])]
    public ?string $context = null;

    /**
     * Données ajoutées par les processeurs Monolog en JSON indenté, null si vides
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_log_entry:read'])]
    public ?string $extra = null;
}
