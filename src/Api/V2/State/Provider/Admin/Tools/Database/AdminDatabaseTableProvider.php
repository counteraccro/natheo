<?php

declare(strict_types=1);
/**
 * Lecture d'une table de la base et de ses colonnes
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\State\Provider\Admin\Tools\Database;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Output\Admin\Tools\Database\AdminDatabaseColumn;
use App\Api\V2\Resource\Admin\Tools\Database\AdminDatabaseTable;
use App\Service\Api\Admin\Tools\Database\ApiAdminDatabaseService;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminDatabaseTable>
 */
final readonly class AdminDatabaseTableProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminDatabaseService $databaseService,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminDatabaseTable
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminDatabaseTable
    {
        $name = (string) ($uriVariables['name'] ?? '');
        $columns = $this->databaseService->getColumns($name)[$name] ?? [];
        if ($columns === []) {
            throw new NotFoundException(
                $this->translator->trans(
                    'database_manager.error.table_not_found',
                    ['table' => $name],
                    domain: 'database_manager',
                ),
            );
        }

        $table = new AdminDatabaseTable();
        $table->name = $name;
        $table->columns = array_map(
            fn(array $column) => new AdminDatabaseColumn(
                $column['name'],
                $column['type'],
                $column['nullable'],
                $column['default'],
                $column['key'],
            ),
            $columns,
        );
        return $table;
    }
}
