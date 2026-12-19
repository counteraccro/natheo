<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider API v2 : un fichier de log et son nombre de lignes par niveau
 */

namespace App\Api\V2\State\Provider\Admin\System\Log;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Mapper\Admin\System\Log\AdminLogMapper;
use App\Api\V2\Resource\Admin\System\Log\AdminLogFile;
use App\Service\Api\Admin\System\Log\ApiAdminLogService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminLogFile>
 */
final readonly class AdminLogFileProvider implements ProviderInterface
{
    public function __construct(private ApiAdminLogService $logService, private TranslatorInterface $translator) {}

    /**
     * Une suppression ne compte pas les lignes du fichier
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminLogFile
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminLogFile
    {
        $file = $this->logService->findFile((string) ($uriVariables['id'] ?? ''));
        if ($file === null) {
            throw new NotFoundException($this->translator->trans('log.error.file_not_found', domain: 'log'));
        }

        $mapper = new AdminLogMapper();
        if ($operation->getMethod() === 'DELETE') {
            return $mapper->mapFileSummary($file);
        }
        return $mapper->mapFile($file, $this->logService->countLevels($file));
    }
}
