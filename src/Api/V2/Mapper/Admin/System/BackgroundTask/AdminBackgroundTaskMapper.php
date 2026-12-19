<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Conversion d'une ligne de l'historique des tâches en ressource AdminBackgroundTask
 */

namespace App\Api\V2\Mapper\Admin\System\BackgroundTask;

use App\Api\V2\Resource\Admin\System\BackgroundTask\AdminBackgroundTask;

final readonly class AdminBackgroundTaskMapper
{
    /**
     * @param array<string, mixed> $row ligne de BackgroundTaskRepository
     * @param string $typeLabel nom de la tâche, libellé d'une tâche qui n'en a pas
     * @return AdminBackgroundTask
     */
    public function map(array $row, string $typeLabel): AdminBackgroundTask
    {
        $resource = new AdminBackgroundTask();
        $resource->id = (int) $row['id'];
        $resource->type = $row['type']->getSlug();
        $resource->label = (string) $row['label'] === '' ? $typeLabel : $row['label'];
        $resource->status = $row['status']->getSlug();
        $resource->source = $row['source']?->getSlug();
        $resource->attempts = (int) $row['attempts'];
        $resource->error = $row['error'];
        $resource->createdAt = $row['createdAt']->format(\DateTimeInterface::ATOM);
        $resource->startedAt = $row['startedAt']?->format(\DateTimeInterface::ATOM);
        $resource->finishedAt = $row['finishedAt']?->format(\DateTimeInterface::ATOM);
        if ($row['startedAt'] !== null && $row['finishedAt'] !== null) {
            $resource->duration = max(0, $row['finishedAt']->getTimestamp() - $row['startedAt']->getTimestamp());
        }
        return $resource;
    }
}
