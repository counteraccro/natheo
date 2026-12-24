<?php

declare(strict_types=1);
/**
 * Fichier d'une sauvegarde de la base, en téléchargement
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\State\Provider\Admin\Tools\Database;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Service\Api\Admin\Tools\Database\ApiAdminDatabaseService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<BinaryFileResponse>
 */
final readonly class AdminDatabaseBackupContentProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminDatabaseService $databaseService,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return BinaryFileResponse
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): BinaryFileResponse
    {
        $backup = $this->databaseService->findBackup((string) ($uriVariables['id'] ?? ''));
        if ($backup === null) {
            throw new NotFoundException(
                $this->translator->trans('database_manager.error.backup_not_found', domain: 'database_manager'),
            );
        }

        $response = new BinaryFileResponse($this->databaseService->getBackupPath($backup['name']));
        $response->headers->set('Content-Type', 'application/sql; charset=UTF-8');
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $backup['name']);
        return $response;
    }
}
