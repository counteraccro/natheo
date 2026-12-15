<?php

declare(strict_types=1);
/**
 * Ressource API v2 d'administration : téléchargement d'une sauvegarde SQL
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Resource\Admin\Tools\Database;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\OpenApi\Model\Response as OpenApiResponse;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Provider\Admin\Tools\Database\AdminDatabaseBackupContentProvider;
use App\Enum\Admin\Module\CoreModuleId;

#[
    ApiResource(
        shortName: 'AdminDatabaseBackupContent',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::DATABASE_MANAGER->value],
        operations: [
            new Get(
                name: 'admin_database_backup_content_get',
                uriTemplate: '/admin/database_backups/{id}/content',
                requirements: ['id' => '[\w-]+\.sql'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(
                    responses: [
                        '200' => new OpenApiResponse(
                            description: 'Script SQL de la sauvegarde',
                            content: new \ArrayObject([
                                'application/sql' => ['schema' => ['type' => 'string', 'format' => 'binary']],
                            ]),
                        ),
                    ],
                    summary: 'Télécharge une sauvegarde',
                ),
                output: false,
                provider: AdminDatabaseBackupContentProvider::class,
            ),
        ],
    ),
]
final class AdminDatabaseBackupContent
{
    public string $id = '';
}
