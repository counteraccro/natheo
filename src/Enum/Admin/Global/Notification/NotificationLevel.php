<?php

declare(strict_types=1);
/**
 * Niveau de notification
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Enum\Admin\Global\Notification;

use App\Enum\Trait\EnumSlugTrait;

enum NotificationLevel: int
{
    use EnumSlugTrait;

    case INFO = 1;
    case WARNING = 2;
    case ALERT = 3;
}
