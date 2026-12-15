<?php

declare(strict_types=1);
/**
 * Index le plus fort qui contient une colonne ; la valeur est le column_key de MySQL
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Enum\Admin\Tools\DatabaseManager;

use App\Enum\Trait\EnumSlugTrait;

enum DatabaseColumnKey: string
{
    use EnumSlugTrait;

    /**
     * Clé primaire
     */
    case PRIMARY = 'PRI';

    /**
     * Index unique
     */
    case UNIQUE = 'UNI';

    /**
     * Index non unique
     */
    case INDEX = 'MUL';
}
