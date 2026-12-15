<?php

declare(strict_types=1);
/**
 * Lecture d'une sauvegarde de la base par son nom de fichier
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\State\Provider\Admin\Tools\Database;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Resource\Admin\Tools\Database\AdminDatabaseBackup;
use App\Service\Api\Admin\Tools\Database\ApiAdminDatabaseService;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminDatabaseBackup>
 */
final readonly class AdminDatabaseBackupProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminDatabaseService $databaseService,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminDatabaseBackup
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminDatabaseBackup
    {
        $backup = $this->databaseService->findBackup((string) ($uriVariables['id'] ?? ''));
        if ($backup === null) {
            throw new NotFoundException(
                $this->translator->trans('database_manager.error.backup_not_found', domain: 'database_manager'),
            );
        }
        return self::map($backup);
    }

    /**
     * @param array{name: string, size: int, createdAt: \DateTimeImmutable} $backup
     * @return AdminDatabaseBackup
     */
    public static function map(array $backup): AdminDatabaseBackup
    {
        $resource = new AdminDatabaseBackup();
        $resource->id = $backup['name'];
        $resource->size = $backup['size'];
        $resource->createdAt = $backup['createdAt'];
        return $resource;
    }
}
