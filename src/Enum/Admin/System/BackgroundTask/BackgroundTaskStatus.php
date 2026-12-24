<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * État d'une tâche en arrière-plan
 */

namespace App\Enum\Admin\System\BackgroundTask;

use App\Enum\Trait\EnumSlugTrait;

enum BackgroundTaskStatus: string
{
    use EnumSlugTrait;

    case WAITING = 'waiting';

    case RUNNING = 'running';

    /**
     * En échec, un nouvel essai est prévu
     */
    case RETRYING = 'retrying';

    case SUCCESS = 'success';

    /**
     * En échec définitif
     */
    case FAILED = 'failed';
}
