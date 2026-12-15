<?php

declare(strict_types=1);
/**
 * Suppression d'une sauvegarde de la base
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\State\Processor\Admin\Tools\Database;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Resource\Admin\Tools\Database\AdminDatabaseBackup;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Service\Api\Admin\Tools\Database\ApiAdminDatabaseService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Filesystem\Exception\IOExceptionInterface;

final class DeleteAdminDatabaseBackupProcessor extends AbstractAdminProcessor
{
    public function __construct(private readonly ApiAdminDatabaseService $databaseService) {}

    /**
     * @param AdminDatabaseBackup $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws IOExceptionInterface le système de fichiers refuse la suppression, réponse 500
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): null
    {
        $this->databaseService->deleteBackup($data->id);
        return null;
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
