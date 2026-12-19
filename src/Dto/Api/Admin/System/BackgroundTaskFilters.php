<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtres propres à l'historique des tâches en arrière-plan, null pour ne pas filtrer
 */

namespace App\Dto\Api\Admin\System;

use App\Enum\Admin\System\BackgroundTask\BackgroundTaskStatus;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskType;

final readonly class BackgroundTaskFilters
{
    /**
     * @param BackgroundTaskType|null $type
     * @param BackgroundTaskStatus|null $status
     */
    public function __construct(public ?BackgroundTaskType $type = null, public ?BackgroundTaskStatus $status = null) {}
}
