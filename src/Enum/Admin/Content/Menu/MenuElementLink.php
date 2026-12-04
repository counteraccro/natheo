<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Destination d'un élément de menu : une page du site, un lien externe par langue ou aucun lien (titre de ses
 * sous-éléments)
 */

namespace App\Enum\Admin\Content\Menu;

use App\Enum\Trait\EnumSlugTrait;

enum MenuElementLink
{
    use EnumSlugTrait;

    case PAGE;

    case URL;

    case NONE;
}
