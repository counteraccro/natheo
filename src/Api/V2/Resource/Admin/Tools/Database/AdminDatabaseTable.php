<?php

declare(strict_types=1);
/**
 * Ressource API v2 d'administration : tables de la base connectée
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Resource\Admin\Tools\Database;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Tools\Database\AdminDatabaseColumn;
use App\Api\V2\State\Provider\Admin\Tools\Database\AdminDatabaseTableCollectionProvider;
use App\Api\V2\State\Provider\Admin\Tools\Database\AdminDatabaseTableProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminDatabaseTable',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::DATABASE_MANAGER->value],
        operations: [
            new GetCollection(
                name: 'admin_database_table_get_collection',
                uriTemplate: '/admin/database_tables',
                paginationEnabled: false,
                normalizationContext: ['groups' => ['admin_database_table:list']],
                errors: [],
                openapi: new OpenApiOperation(
                    summary: 'Les tables de la base',
                    description: 'Tables triées par nom, avec leur nombre exact de lignes et leur taille en octets, ' .
                        'index compris.',
                ),
                provider: AdminDatabaseTableCollectionProvider::class,
            ),
            new Get(
                name: 'admin_database_table_get',
                uriTemplate: '/admin/database_tables/{name}',
                requirements: ['name' => '[\w$-]+'],
                normalizationContext: ['groups' => ['admin_database_table:read']],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(
                    summary: 'Une table de la base et ses colonnes',
                    description: 'Colonnes dans l\'ordre de la table. 404 pour une table absente de la base.',
                ),
                provider: AdminDatabaseTableProvider::class,
            ),
        ],
    ),
]
final class AdminDatabaseTable
{
    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_database_table:list', 'admin_database_table:read'])]
    public string $name = '';

    /**
     * Nombre de lignes, exact jusqu'à 100 000 et estimé par la base au-delà
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_database_table:list'])]
    public int $rowCount = 0;

    /**
     * Taille en octets, index compris
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_database_table:list'])]
    public int $size = 0;

    /**
     * @var AdminDatabaseColumn[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_database_table:read'])]
    public array $columns = [];
}
