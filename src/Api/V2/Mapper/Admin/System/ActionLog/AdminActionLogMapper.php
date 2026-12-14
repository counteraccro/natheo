<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Conversion d'une ligne du journal des actions en ressource AdminActionLog
 */

namespace App\Api\V2\Mapper\Admin\System\ActionLog;

use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Resource\Admin\System\ActionLog\AdminActionLog;

final readonly class AdminActionLogMapper
{
    /**
     * @param array<string, mixed> $row ligne de ActionLogRepository
     * @return AdminActionLog
     */
    public function map(array $row): AdminActionLog
    {
        $resource = new AdminActionLog();
        $resource->id = (int) $row['id'];
        $resource->createdAt =
            $row['createdAt'] instanceof \DateTimeInterface ? $row['createdAt']->format(\DateTimeInterface::ATOM) : '';
        $resource->user = $this->author($row['userId'], $row['userLogin']);
        $resource->impersonator = $this->author($row['impersonatorId'], $row['impersonatorLogin']);
        $resource->module = (string) $row['module'];
        $resource->action = (string) $row['action'];
        $resource->resource = (string) $row['resource'];
        $resource->resourceId = $row['resourceId'];
        $resource->label = $row['label'];
        $resource->ip = $row['ip'];
        $resource->changes = is_array($row['changes']) ? array_values(array_map('strval', $row['changes'])) : null;
        return $resource;
    }

    /**
     * @param mixed $id
     * @param mixed $login
     * @return AdminAuthor|null
     */
    private function author(mixed $id, mixed $login): ?AdminAuthor
    {
        return $id === null ? null : new AdminAuthor((int) $id, (string) $login);
    }
}
