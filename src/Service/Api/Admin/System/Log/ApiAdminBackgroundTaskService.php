<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Historique des tâches en arrière-plan pour l'API d'administration : lecture et purge
 */

namespace App\Service\Api\Admin\System\Log;

use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Dto\Api\Admin\System\BackgroundTaskFilters;
use App\Entity\Admin\System\BackgroundTask;
use App\Enum\Admin\System\Option\SystemOption;
use App\Repository\Admin\System\BackgroundTaskRepository;
use App\Service\Api\AppApiService;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiAdminBackgroundTaskService extends AppApiService
{
    /**
     * @param AdminCollectionQuery $query
     * @param BackgroundTaskFilters $filters
     * @return Paginator
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getCollection(AdminCollectionQuery $query, BackgroundTaskFilters $filters): Paginator
    {
        return $this->getBackgroundTaskRepository()->getAdminCollection($query, $filters);
    }

    /**
     * @param int $id
     * @return array<string, mixed>|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function find(int $id): ?array
    {
        return $this->getBackgroundTaskRepository()->findAdminItem($id);
    }

    /**
     * Nombre de jours de conservation de l'historique, 0 quand il est gardé sans limite
     * @return int
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getPurgeDays(): int
    {
        return $this->getSystemOptions()->int(SystemOption::BACKGROUND_TASK_PURGE_DAYS);
    }

    /**
     * Supprime les tâches plus anciennes que getPurgeDays() jours, comptés en jours entiers
     * @return int nombre de tâches supprimées
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function purge(): int
    {
        $before = $this->getPurgeLimit(SystemOption::BACKGROUND_TASK_PURGE_DAYS);
        return $before === null ? 0 : $this->getBackgroundTaskRepository()->purgeBefore($before);
    }

    /**
     * @return BackgroundTaskRepository
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getBackgroundTaskRepository(): BackgroundTaskRepository
    {
        /** @var BackgroundTaskRepository $repository */
        $repository = $this->getRepository(BackgroundTask::class);
        return $repository;
    }
}
