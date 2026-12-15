<?php

declare(strict_types=1);
/**
 * Lecture des tables et colonnes de la base pour l'éditeur du gestionnaire SQL
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\State\Provider\Admin\Tools\SqlQuery;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Output\Admin\Tools\SqlQuery\AdminSqlSchemaColumn;
use App\Api\V2\Output\Admin\Tools\SqlQuery\AdminSqlSchemaTable;
use App\Api\V2\Resource\Admin\Tools\SqlQuery\AdminSqlQuerySchema;
use App\Service\Api\Admin\Tools\Database\ApiAdminDatabaseService;

/**
 * @implements ProviderInterface<AdminSqlQuerySchema>
 */
final readonly class AdminSqlQuerySchemaProvider implements ProviderInterface
{
    public function __construct(private ApiAdminDatabaseService $databaseService) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminSqlQuerySchema
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminSqlQuerySchema
    {
        $schema = new AdminSqlQuerySchema();
        $schema->platform = $this->databaseService->isPostgreSql() ? 'postgresql' : 'mysql';
        foreach ($this->databaseService->getColumns() as $table => $columns) {
            $schema->tables[] = new AdminSqlSchemaTable(
                (string) $table,
                array_map(fn(array $column) => new AdminSqlSchemaColumn($column['name'], $column['type']), $columns),
            );
        }
        return $schema;
    }
}
