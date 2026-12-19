<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Conversion d'une ligne de l'historique des tâches en ressource AdminBackgroundTask
 */

namespace App\Api\V2\Mapper\Admin\System\BackgroundTask;

use App\Api\V2\Resource\Admin\System\BackgroundTask\AdminBackgroundTask;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskError;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class AdminBackgroundTaskMapper
{
    public function __construct(private TranslatorInterface $translator) {}

    /**
     * @param array<string, mixed> $row ligne de BackgroundTaskRepository
     * @return AdminBackgroundTask
     */
    public function map(array $row): AdminBackgroundTask
    {
        $resource = new AdminBackgroundTask();
        $resource->id = (int) $row['id'];
        $resource->type = $row['type']->getSlug();
        $resource->label =
            (string) $row['label'] === '' ? $row['type']->label()->trans($this->translator) : $row['label'];
        $resource->status = $row['status']->getSlug();
        $resource->source = $row['source']?->getSlug();
        $resource->attempts = (int) $row['attempts'];
        $error = BackgroundTaskError::tryFrom((string) $row['error']);
        $resource->error = $error?->label()->trans($this->translator) ?? $row['error'];
        $resource->createdAt = $row['createdAt']->format(\DateTimeInterface::ATOM);
        $resource->startedAt = $row['startedAt']?->format(\DateTimeInterface::ATOM);
        $resource->finishedAt = $row['finishedAt']?->format(\DateTimeInterface::ATOM);
        if ($row['startedAt'] !== null && $row['finishedAt'] !== null) {
            $resource->duration = max(0, $row['finishedAt']->getTimestamp() - $row['startedAt']->getTimestamp());
        }
        return $resource;
    }
}
