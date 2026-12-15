<?php

declare(strict_types=1);
/**
 * Ressource API v2 d'administration : exécution d'une requête du gestionnaire SQL en lecture seule
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Resource\Admin\Tools\SqlQuery;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Input\Admin\Tools\SqlQuery\CreateSqlQueryExecutionInput;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Processor\Admin\Tools\SqlQuery\CreateAdminSqlQueryExecutionProcessor;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminSqlQueryExecution',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::SQL_MANAGER->value],
        operations: [
            new Post(
                name: 'admin_sql_query_execution_post',
                uriTemplate: '/admin/sql_query_executions',
                status: 200,
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Exécute une requête de lecture',
                    description: 'Une instruction de lecture (SELECT, WITH, SHOW, DESCRIBE, DESC, EXPLAIN), exécutée ' .
                        'dans une transaction en lecture seule toujours annulée, durée bornée, 500 lignes au plus. ' .
                        'Une requête refusée ou une erreur de la base donne un 422 sur query. Rien n\'est écrit ' .
                        'ni journalisé.',
                ),
                normalizationContext: ['groups' => ['admin_sql_query_execution:read']],
                input: CreateSqlQueryExecutionInput::class,
                processor: CreateAdminSqlQueryExecutionProcessor::class,
            ),
            new NotExposed(uriTemplate: '/admin/sql_query_executions/{id}'),
        ],
    ),
]
final class AdminSqlQueryExecution
{
    #[ApiProperty(identifier: true)]
    public int $id = 0;

    /**
     * Noms des colonnes, dans l'ordre du résultat
     * @var string[]
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_sql_query_execution:read'])]
    public array $columns = [];

    /**
     * Lignes, une valeur texte ou null par colonne
     * @var array<int, array<int, string|null>>
     */
    #[
        ApiProperty(
            required: true,
            schema: [
                'type' => 'array',
                'items' => ['type' => 'array', 'items' => ['type' => ['string', 'null']]],
            ],
        ),
    ]
    #[Groups(['admin_sql_query_execution:read'])]
    public array $rows = [];

    #[ApiProperty(required: true)]
    #[Groups(['admin_sql_query_execution:read'])]
    public int $rowCount = 0;

    /**
     * Vrai quand le résultat dépasse 500 lignes : seules les 500 premières sont renvoyées
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_sql_query_execution:read'])]
    public bool $truncated = false;

    /**
     * Durée de la requête, en millisecondes
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_sql_query_execution:read'])]
    public int $duration = 0;
}
