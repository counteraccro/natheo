<?php

declare(strict_types=1);
/**
 * Ressource API v2 d'administration : tables et colonnes de la base, pour la saisie d'une requête du gestionnaire SQL
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Resource\Admin\Tools\SqlQuery;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Tools\SqlQuery\AdminSqlSchemaTable;
use App\Api\V2\State\Provider\Admin\Tools\SqlQuery\AdminSqlQuerySchemaProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminSqlQuerySchema',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::SQL_MANAGER->value],
        operations: [
            new Get(
                name: 'admin_sql_query_schema_get',
                uriTemplate: '/admin/sql_query_schema',
                errors: [],
                openapi: new OpenApiOperation(
                    summary: 'Les tables et colonnes de la base',
                    description: 'Schéma réel de la base connectée, lu en une requête, pour la complétion et le ' .
                        'panneau des tables de l\'éditeur.',
                ),
                normalizationContext: ['groups' => ['admin_sql_query_schema:read']],
                provider: AdminSqlQuerySchemaProvider::class,
            ),
        ],
    ),
]
final class AdminSqlQuerySchema
{
    /**
     * Plateforme de la base, pour le dialecte de l'éditeur
     */
    #[ApiProperty(required: true, identifier: false, schema: ['type' => 'string', 'enum' => ['mysql', 'postgresql']])]
    #[Groups(['admin_sql_query_schema:read'])]
    public string $platform = 'mysql';

    /**
     * Tables triées par nom
     * @var AdminSqlSchemaTable[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_sql_query_schema:read'])]
    public array $tables = [];
}
