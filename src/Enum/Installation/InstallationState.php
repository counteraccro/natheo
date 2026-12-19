<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Avancement de l'installation vu par un navigateur
 */

namespace App\Enum\Installation;

use App\Enum\Trait\EnumSlugTrait;

enum InstallationState
{
    use EnumSlugTrait;

    case NEW;

    /**
     * Commencée par ce navigateur, qui en a le jeton
     */
    case RESUMABLE;

    /**
     * Commencée ailleurs
     */
    case STARTED;

    /**
     * La base configurée contient déjà un site, sans NATHEO_INSTALLED=1
     */
    case UNDECLARED;
}
