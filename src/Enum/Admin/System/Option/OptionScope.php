<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Portée d'une option : réglage du site ou préférence d'un utilisateur
 */

namespace App\Enum\Admin\System\Option;

enum OptionScope: string
{
    case SYSTEM = 'system';

    case USER = 'user';
}
