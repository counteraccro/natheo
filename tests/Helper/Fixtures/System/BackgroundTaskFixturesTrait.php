<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fixture de l'historique des tâches en arrière-plan
 */

namespace App\Tests\Helper\Fixtures\System;

use App\Entity\Admin\System\BackgroundTask;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskSource;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskStatus;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskType;

trait BackgroundTaskFixturesTrait
{
    /**
     * Création d'une tâche en arrière-plan, par défaut un email envoyé par la commande
     * @param array $customData
     * @param bool $persist
     * @return BackgroundTask
     */
    public function createBackgroundTask(array $customData = [], bool $persist = true): BackgroundTask
    {
        $data = [
            'type' => BackgroundTaskType::EMAIL,
            'label' => 'Bienvenue',
            'status' => BackgroundTaskStatus::SUCCESS,
            'source' => BackgroundTaskSource::COMMAND,
            'attempts' => 1,
            'createdAt' => new \DateTimeImmutable(),
        ];
        $task = $this->initEntity(BackgroundTask::class, array_merge($data, $customData));

        if ($persist) {
            $this->persistAndFlush($task);
        }
        return $task;
    }
}
