<?php

declare(strict_types=1);
/**
 * Lecture des sauvegardes de la base
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\State\Provider\Admin\Tools\Database;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Resource\Admin\Tools\Database\AdminDatabaseBackup;
use App\Service\Api\Admin\Tools\Database\ApiAdminDatabaseService;

/**
 * @implements ProviderInterface<AdminDatabaseBackup>
 */
final readonly class AdminDatabaseBackupCollectionProvider implements ProviderInterface
{
    public function __construct(private ApiAdminDatabaseService $databaseService) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminDatabaseBackup[]
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return array_map(AdminDatabaseBackupProvider::map(...), $this->databaseService->getBackups());
    }
}
