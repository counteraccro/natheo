<?php

declare(strict_types=1);
/**
 * Ressource API v2 d'administration : sauvegardes SQL de la base
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Resource\Admin\Tools\Database;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Input\Admin\Tools\Database\CreateDatabaseBackupInput;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Processor\Admin\Tools\Database\CreateAdminDatabaseBackupProcessor;
use App\Api\V2\State\Processor\Admin\Tools\Database\DeleteAdminDatabaseBackupProcessor;
use App\Api\V2\State\Provider\Admin\Tools\Database\AdminDatabaseBackupCollectionProvider;
use App\Api\V2\State\Provider\Admin\Tools\Database\AdminDatabaseBackupProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminDatabaseBackup',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::DATABASE_MANAGER->value],
        operations: [
            new GetCollection(
                name: 'admin_database_backup_get_collection',
                uriTemplate: '/admin/database_backups',
                paginationEnabled: false,
                normalizationContext: ['groups' => ['admin_database_backup:list']],
                errors: [],
                openapi: new OpenApiOperation(
                    summary: 'Les sauvegardes de la base',
                    description: 'Fichiers .sql du dossier des sauvegardes, le plus récent d\'abord.',
                ),
                provider: AdminDatabaseBackupCollectionProvider::class,
            ),
            new Post(
                name: 'admin_database_backup_post',
                uriTemplate: '/admin/database_backups',
                status: 202,
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Lance une sauvegarde de la base',
                    description: 'La sauvegarde est écrite en arrière-plan par la file de messages. Une ' .
                        'notification prévient l\'auteur à la fin, avec un lien vers l\'écran des sauvegardes.',
                ),
                input: CreateDatabaseBackupInput::class,
                output: false,
                processor: CreateAdminDatabaseBackupProcessor::class,
            ),
            new Delete(
                name: 'admin_database_backup_delete',
                uriTemplate: '/admin/database_backups/{id}',
                requirements: ['id' => '[\w-]+\.sql'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(summary: 'Supprime une sauvegarde'),
                provider: AdminDatabaseBackupProvider::class,
                processor: DeleteAdminDatabaseBackupProcessor::class,
            ),
            new NotExposed(uriTemplate: '/admin/database_backups/{id}', requirements: ['id' => '[\w-]+\.sql']),
        ],
    ),
]
final class AdminDatabaseBackup
{
    /**
     * Nom du fichier (file_dump_2026-12-15-10-30-00.sql)
     */
    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_database_backup:list'])]
    public string $id = '';

    /**
     * Taille en octets
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_database_backup:list'])]
    public int $size = 0;

    /**
     * Date de la dernière écriture du fichier
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_database_backup:list'])]
    public ?\DateTimeImmutable $createdAt = null;
}
