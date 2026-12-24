<?php

declare(strict_types=1);
/**
 * Demande d'une sauvegarde de la base, écrite en arrière-plan
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\State\Processor\Admin\Tools\Database;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\Tools\Database\CreateDatabaseBackupInput;
use App\Api\V2\Resource\Admin\Tools\Database\AdminDatabaseBackup;
use App\Api\V2\Security\CurrentUserResolver;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Enum\Admin\Tools\DatabaseManager\DatabaseBackupContent;
use App\Message\Tools\DumpSql;
use App\Service\Api\Admin\Tools\Database\ApiAdminDatabaseService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Messenger\MessageBusInterface;

final class CreateAdminDatabaseBackupProcessor extends AbstractAdminProcessor
{
    public function __construct(
        private readonly ApiAdminDatabaseService $databaseService,
        private readonly MessageBusInterface $bus,
        private readonly CurrentUserResolver $userResolver,
    ) {}

    /**
     * @param CreateDatabaseBackupInput $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminDatabaseBackup la sauvegarde à venir, pour le journal
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws ExceptionInterface
     */
    protected function write(
        mixed $data,
        Operation $operation,
        array $uriVariables,
        array $context,
    ): AdminDatabaseBackup {
        $fileName = $this->databaseService->getNewBackupFileName(trim((string) $data->name));
        $tables = array_values(array_unique($data->tables));
        $this->bus->dispatch(
            new DumpSql(
                [
                    'filename' => pathinfo($fileName, PATHINFO_FILENAME),
                    'all' => $tables === [],
                    'tables' => $tables,
                    'data' => DatabaseBackupContent::tryFromSlug($data->content)?->value,
                ],
                (int) $this->userResolver->getUser()?->getId(),
                $context['request']?->getLocale(),
            ),
        );

        $backup = new AdminDatabaseBackup();
        $backup->id = $fileName;
        return $backup;
    }

    /**
     * @param mixed $resource
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        return $resource instanceof AdminDatabaseBackup ? $resource->id : null;
    }
}
