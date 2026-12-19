<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Purges quotidiennes, tracées dans le log maintenance et dans l'historique des tâches
 */

namespace App\Service\Global\BackgroundTask;

use App\Dto\Global\PurgeResult;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskType;
use App\Service\Api\Admin\Global\Notification\ApiAdminNotificationService;
use App\Service\Api\Admin\System\Log\ApiAdminActionLogService;
use App\Service\Api\Admin\System\Log\ApiAdminBackgroundTaskService;
use App\Service\LoggerService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

readonly class MaintenancePurges
{
    public function __construct(
        private ApiAdminActionLogService $actionLogService,
        private ApiAdminNotificationService $notificationService,
        private ApiAdminBackgroundTaskService $backgroundTaskService,
        private BackgroundTaskRecorder $recorder,
        private LoggerService $loggerService,
    ) {}

    /**
     * @return PurgeResult
     * @throws \Throwable
     */
    public function purgeActionLog(): PurgeResult
    {
        $result = $this->run(BackgroundTaskType::ACTION_LOG_PURGE, $this->actionLogService);
        if ($result->days > 0) {
            $this->loggerService->logActionLogPurge($result->count, $result->days);
        }
        return $result;
    }

    /**
     * @return PurgeResult
     * @throws \Throwable
     */
    public function purgeNotifications(): PurgeResult
    {
        $result = $this->run(BackgroundTaskType::NOTIFICATION_PURGE, $this->notificationService);
        if ($result->days > 0) {
            $this->loggerService->logNotificationPurge($result->count, $result->days);
        }
        return $result;
    }

    /**
     * @return PurgeResult
     * @throws \Throwable
     */
    public function purgeBackgroundTasks(): PurgeResult
    {
        $result = $this->run(BackgroundTaskType::BACKGROUND_TASK_PURGE, $this->backgroundTaskService);
        if ($result->days > 0) {
            $this->loggerService->logBackgroundTaskPurge($result->count, $result->days);
        }
        return $result;
    }

    /**
     * @param BackgroundTaskType $type
     * @param ApiAdminActionLogService|ApiAdminNotificationService|ApiAdminBackgroundTaskService $service
     * @return PurgeResult
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws \Throwable
     */
    private function run(
        BackgroundTaskType $type,
        ApiAdminActionLogService|ApiAdminNotificationService|ApiAdminBackgroundTaskService $service,
    ): PurgeResult {
        $days = $service->getPurgeDays();
        if ($days === 0) {
            return new PurgeResult(0, 0);
        }
        $task = $this->recorder->create($type);
        $this->recorder->start($task);
        try {
            $count = $service->purge();
        } catch (\Throwable $exception) {
            $this->recorder->fail($task, $exception->getMessage());
            throw $exception;
        }
        $this->recorder->succeed($task);
        return new PurgeResult($days, $count);
    }
}
