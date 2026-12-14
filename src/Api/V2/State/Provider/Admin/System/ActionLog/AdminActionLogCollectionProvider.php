<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider de la collection du journal des actions
 */

namespace App\Api\V2\State\Provider\Admin\System\ActionLog;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\TraversablePaginator;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Filter\Admin\DateFilter;
use App\Api\V2\Filter\Admin\IdentifierFilter;
use App\Api\V2\Filter\Admin\KeywordFilter;
use App\Api\V2\Mapper\Admin\System\ActionLog\AdminActionLogMapper;
use App\Api\V2\Resource\Admin\System\ActionLog\AdminActionLog;
use App\Api\V2\State\Provider\Admin\AdminCollectionPaginator;
use App\Api\V2\State\Provider\Admin\AdminCollectionQueryReader;
use App\Dto\Api\Admin\System\ActionLogFilters;
use App\Service\Api\Admin\System\Log\ApiAdminActionLogService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * @implements ProviderInterface<AdminActionLog>
 */
final readonly class AdminActionLogCollectionProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminActionLogService $actionLogService,
        private AdminCollectionQueryReader $queryReader,
        private AdminCollectionPaginator $paginator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return TraversablePaginator<AdminActionLog>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): TraversablePaginator
    {
        $query = $this->queryReader->read($operation, $context);
        $filters = new ActionLogFilters(
            userId: IdentifierFilter::getValue($operation, 'user'),
            module: KeywordFilter::getValue($operation, 'module'),
            action: KeywordFilter::getValue($operation, 'action'),
            resource: KeywordFilter::getValue($operation, 'resource'),
            resourceId: KeywordFilter::getValue($operation, 'resourceId'),
            from: DateFilter::getValue($operation, 'from'),
            to: DateFilter::getValue($operation, 'to'),
        );
        $mapper = new AdminActionLogMapper();
        return $this->paginator->paginate(
            $operation,
            $query,
            $this->actionLogService->getCollection($query, $filters),
            fn(array $row) => $mapper->map($row),
        );
    }
}
