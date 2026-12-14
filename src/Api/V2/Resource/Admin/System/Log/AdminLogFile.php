<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : fichier de log du dossier var/log
 */

namespace App\Api\V2\Resource\Admin\System\Log;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Filter\Admin\LogChannelFilter;
use App\Api\V2\Filter\Admin\LogDateFilter;
use App\Api\V2\Filter\Admin\LogEnvironmentFilter;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\System\Log\AdminLogLevelCount;
use App\Api\V2\State\Processor\Admin\System\Log\DeleteAdminLogFileProcessor;
use App\Api\V2\State\Provider\Admin\System\Log\AdminLogFileCollectionProvider;
use App\Api\V2\State\Provider\Admin\System\Log\AdminLogFileProvider;
use App\Enum\Admin\Module\CoreModuleId;
use App\Enum\Admin\System\Log\LogChannel;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminLogFile',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::LOG->value],
        operations: [
            new GetCollection(
                name: 'admin_log_file_get_collection',
                uriTemplate: '/admin/log_files',
                paginationEnabled: false,
                normalizationContext: ['groups' => ['admin_log_file:list']],
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les fichiers de log',
                    description: 'Fichiers .log du dossier var/log, par date de leur nom décroissante, les fichiers ' .
                        'sans date à la fin.',
                ),
                provider: AdminLogFileCollectionProvider::class,
                parameters: [
                    LogDateFilter::PARAMETER => new QueryParameter(
                        filter: LogDateFilter::class,
                        property: 'date',
                        description: 'Date du nom du fichier (AAAA-MM-JJ)',
                    ),
                    LogEnvironmentFilter::PARAMETER => new QueryParameter(
                        filter: LogEnvironmentFilter::class,
                        property: 'environment',
                        description: 'Environnement Symfony qui a écrit le fichier',
                    ),
                    LogChannelFilter::PARAMETER => new QueryParameter(
                        filter: LogChannelFilter::class,
                        property: 'channel',
                        description: 'Canal du fichier',
                    ),
                ],
            ),
            new Get(
                name: 'admin_log_file_get',
                uriTemplate: '/admin/log_files/{id}',
                requirements: ['id' => '[A-Za-z0-9_-]+'],
                normalizationContext: ['groups' => ['admin_log_file:read', AdminLogLevelCount::GROUP]],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(
                    summary: 'Un fichier de log, avec son nombre de lignes par niveau',
                    description: 'L\'identifiant est le chemin relatif à var/log encodé en base64url.',
                ),
                provider: AdminLogFileProvider::class,
            ),
            new Delete(
                name: 'admin_log_file_delete',
                uriTemplate: '/admin/log_files/{id}',
                requirements: ['id' => '[A-Za-z0-9_-]+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(
                    summary: 'Supprime un fichier de log',
                    description: 'Le fichier du jour est recréé par la prochaine écriture de l\'application.',
                ),
                provider: AdminLogFileProvider::class,
                processor: DeleteAdminLogFileProcessor::class,
            ),
        ],
    ),
]
final class AdminLogFile
{
    /**
     * Chemin relatif à var/log encodé en base64url
     */
    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_log_file:read', 'admin_log_file:list'])]
    public string $id = '';

    /**
     * Chemin relatif à var/log (cms/prod/auth-2026-12-14.log)
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_log_file:read', 'admin_log_file:list'])]
    public string $path = '';

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => LogChannel::class],
        ),
    ]
    #[Groups(['admin_log_file:read', 'admin_log_file:list'])]
    public string $channel = '';

    /**
     * Environnement Symfony lu dans le nom, null s'il n'y figure pas
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_log_file:read', 'admin_log_file:list'])]
    public ?string $environment = null;

    /**
     * Date du nom du fichier (AAAA-MM-JJ), null pour un fichier sans rotation
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_log_file:read', 'admin_log_file:list'])]
    public ?string $date = null;

    /**
     * Taille en octets
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_log_file:read', 'admin_log_file:list'])]
    public int $size = 0;

    /**
     * Date de la dernière écriture
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_log_file:read', 'admin_log_file:list'])]
    public string $updatedAt = '';

    /**
     * Lignes non vides du fichier
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_log_file:read'])]
    public int $lineCount = 0;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_log_file:read'])]
    public ?AdminLogLevelCount $levelCounts = null;
}
