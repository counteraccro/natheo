<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider API v2 : fichiers de log filtrés par date, environnement et canal
 */

namespace App\Api\V2\State\Provider\Admin\System\Log;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Filter\Admin\DateFilter;
use App\Api\V2\Filter\Admin\KeywordFilter;
use App\Api\V2\Filter\Admin\LogChannelFilter;
use App\Api\V2\Mapper\Admin\System\Log\AdminLogMapper;
use App\Api\V2\Resource\Admin\System\Log\AdminLogFile;
use App\Service\Api\Admin\System\Log\ApiAdminLogService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * @implements ProviderInterface<AdminLogFile>
 */
final readonly class AdminLogFileCollectionProvider implements ProviderInterface
{
    public function __construct(private ApiAdminLogService $logService) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminLogFile[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $mapper = new AdminLogMapper();
        return array_map(
            fn(array $file) => $mapper->mapFileSummary($file),
            $this->logService->getFiles(
                DateFilter::getValue($operation, 'date'),
                KeywordFilter::getValue($operation, 'environment'),
                LogChannelFilter::getValue($operation),
            ),
        );
    }
}
