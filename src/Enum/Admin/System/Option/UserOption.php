<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Clés des options utilisateur du cœur : clé en base et identifiant d'API
 */

namespace App\Enum\Admin\System\Option;

enum UserOption: string
{
    case LANGUAGE = 'language';

    case ITEMS_PER_PAGE = 'items_per_page';

    case ADMIN_THEME = 'admin_theme';

    case NAME_DISPLAY = 'name_display';
}
