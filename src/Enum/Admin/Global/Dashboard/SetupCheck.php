<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Vérifications du guide de configuration du tableau de bord, dans l'ordre d'affichage
 */

namespace App\Enum\Admin\Global\Dashboard;

use App\Enum\Trait\EnumSlugTrait;

enum SetupCheck
{
    use EnumSlugTrait;

    case SITE_NAME;

    case SITE_ADDRESS;

    case SITE_OPEN;

    case API_TOKEN;
}
