<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture du journal des actions du back-office pour l'API d'administration
 */

namespace App\Service\Api\Admin\System\Log;

use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Dto\Api\Admin\System\ActionLogFilters;
use App\Entity\Admin\System\ActionLog;
use App\Enum\Admin\System\Option\SystemOption;
use App\Repository\Admin\System\ActionLogRepository;
use App\Service\Api\AppApiService;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiAdminActionLogService extends AppApiService
{
    /**
     * @param AdminCollectionQuery $query
     * @param ActionLogFilters $filters
     * @return Paginator
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getCollection(AdminCollectionQuery $query, ActionLogFilters $filters): Paginator
    {
        return $this->getActionLogRepository()->getAdminCollection($query, $filters);
    }

    /**
     * @param int $id
     * @return array<string, mixed>|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function find(int $id): ?array
    {
        return $this->getActionLogRepository()->findAdminItem($id);
    }

    /**
     * Comptes, modules et actions présents dans le journal
     * @return array{users: list<array{id: int, login: string}>, modules: string[], actions: string[]}
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getFilterValues(): array
    {
        return $this->getActionLogRepository()->getFilterValues();
    }

    /**
     * Nombre de jours de conservation du journal, 0 quand il est gardé sans limite
     * @return int
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getPurgeDays(): int
    {
        return $this->getSystemOptions()->int(SystemOption::ACTION_LOG_PURGE_DAYS);
    }

    /**
     * Supprime les actions plus anciennes que getPurgeDays() jours, comptés en jours entiers
     * @return int nombre d'actions supprimées
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function purge(): int
    {
        $days = $this->getPurgeDays();
        if ($days === 0) {
            return 0;
        }
        $before = (new \DateTimeImmutable('today'))->modify('-' . $days . ' days');
        return $this->getActionLogRepository()->purgeBefore($before);
    }

    /**
     * @return ActionLogRepository
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getActionLogRepository(): ActionLogRepository
    {
        /** @var ActionLogRepository $repository */
        $repository = $this->getRepository(ActionLog::class);
        return $repository;
    }
}
