<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * État de la commande messenger:consume
 */

namespace App\Enum\Admin\System\Information;

use App\Enum\Trait\EnumSlugTrait;

enum WorkerState
{
    use EnumSlugTrait;

    case ACTIVE;
    case STOPPED;
    case NEVER_STARTED;
}
