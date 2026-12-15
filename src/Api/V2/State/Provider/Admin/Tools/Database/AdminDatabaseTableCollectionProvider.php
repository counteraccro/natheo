<?php

declare(strict_types=1);
/**
 * Lecture des tables de la base
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\State\Provider\Admin\Tools\Database;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Resource\Admin\Tools\Database\AdminDatabaseTable;
use App\Service\Api\Admin\Tools\Database\ApiAdminDatabaseService;

/**
 * @implements ProviderInterface<AdminDatabaseTable>
 */
final readonly class AdminDatabaseTableCollectionProvider implements ProviderInterface
{
    public function __construct(private ApiAdminDatabaseService $databaseService) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminDatabaseTable[]
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return array_map(function (array $row) {
            $table = new AdminDatabaseTable();
            $table->name = $row['name'];
            $table->rowCount = $row['rowCount'];
            $table->size = $row['size'];
            return $table;
        }, $this->databaseService->getTables());
    }
}
