<?php

declare(strict_types=1);
/**
 * Actions propres à la médiathèque dans le journal des actions
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Enum\Admin\Content\Media;

enum MediaLogAction: string
{
    case MOVE = 'move';

    case TRASH = 'trash';

    case RESTORE = 'restore';
}
