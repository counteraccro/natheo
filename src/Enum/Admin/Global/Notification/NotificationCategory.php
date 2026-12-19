<?php

declare(strict_types=1);
/**
 * Catégorie de notification
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Enum\Admin\Global\Notification;

use App\Enum\Trait\EnumSlugTrait;

enum NotificationCategory: string
{
    use EnumSlugTrait;

    case COMMENT = 'comment';

    case ADMIN = 'admin';

    case SQL = 'SQL';

    case PAGE = 'page';
}
