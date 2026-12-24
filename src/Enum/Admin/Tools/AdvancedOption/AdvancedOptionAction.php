<?php

declare(strict_types=1);
/**
 * Actions des options avancées
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Enum\Admin\Tools\AdvancedOption;

use App\Enum\Trait\EnumSlugTrait;

enum AdvancedOptionAction: string
{
    use EnumSlugTrait;

    /**
     * Bascule APP_ENV entre dev et prod, puis vide le cache
     */
    case SWITCH_ENVIRONMENT = 'switch_environment';

    /**
     * Recrée la base avec les données de démonstration, mode debug et environnement dev seulement
     */
    case RESET_DATA = 'reset_data';

    /**
     * Supprime la base, mode debug seulement
     */
    case RESET_DATABASE = 'reset_database';

    /**
     * Vrai si l'action détruit les données et demande la saisie du nom de la base
     * @return bool
     */
    public function isDestructive(): bool
    {
        return $this !== self::SWITCH_ENVIRONMENT;
    }
}
