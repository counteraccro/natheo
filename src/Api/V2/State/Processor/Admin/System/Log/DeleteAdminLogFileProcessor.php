<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Processor API v2 : suppression d'un fichier de log
 */

namespace App\Api\V2\State\Processor\Admin\System\Log;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Resource\Admin\System\Log\AdminLogFile;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Service\Api\Admin\System\Log\ApiAdminLogService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @extends AbstractAdminProcessor<AdminLogFile, null>
 */
final class DeleteAdminLogFileProcessor extends AbstractAdminProcessor
{
    public function __construct(
        private readonly ApiAdminLogService $logService,
        private readonly TranslatorInterface $logTranslator,
    ) {}

    /**
     * @param AdminLogFile $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): null
    {
        $file = $this->logService->findFile($data->id);
        if ($file === null || !$this->logService->deleteFile($file)) {
            throw new NotFoundException($this->logTranslator->trans('log.error.file_not_found', domain: 'log'));
        }
        return null;
    }

    /**
     * @param mixed $resource
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        return $resource instanceof AdminLogFile ? $resource->path : null;
    }
}
