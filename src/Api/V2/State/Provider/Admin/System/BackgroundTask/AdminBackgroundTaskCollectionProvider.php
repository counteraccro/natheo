<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider de la collection des tâches en arrière-plan
 */

namespace App\Api\V2\State\Provider\Admin\System\BackgroundTask;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\TraversablePaginator;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Filter\Admin\BackgroundTaskStatusFilter;
use App\Api\V2\Filter\Admin\BackgroundTaskTypeFilter;
use App\Api\V2\Mapper\Admin\System\BackgroundTask\AdminBackgroundTaskMapper;
use App\Api\V2\Resource\Admin\System\BackgroundTask\AdminBackgroundTask;
use App\Api\V2\State\Provider\Admin\AdminCollectionPaginator;
use App\Api\V2\State\Provider\Admin\AdminCollectionQueryReader;
use App\Dto\Api\Admin\System\BackgroundTaskFilters;
use App\Service\Api\Admin\System\Log\ApiAdminBackgroundTaskService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminBackgroundTask>
 */
final readonly class AdminBackgroundTaskCollectionProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminBackgroundTaskService $backgroundTaskService,
        private AdminCollectionQueryReader $queryReader,
        private AdminCollectionPaginator $paginator,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return TraversablePaginator<AdminBackgroundTask>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): TraversablePaginator
    {
        $query = $this->queryReader->read($operation, $context);
        $filters = new BackgroundTaskFilters(
            type: BackgroundTaskTypeFilter::getValue($operation),
            status: BackgroundTaskStatusFilter::getValue($operation),
        );
        $mapper = new AdminBackgroundTaskMapper();
        return $this->paginator->paginate(
            $operation,
            $query,
            $this->backgroundTaskService->getCollection($query, $filters),
            fn(array $row) => $mapper->map($row, $row['type']->label()->trans($this->translator)),
        );
    }
}
