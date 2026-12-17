<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Canal d'un fichier de log, déduit de son nom
 */

namespace App\Enum\Admin\System\Log;

use App\Enum\Trait\EnumSlugTrait;

enum LogChannel: string
{
    use EnumSlugTrait;

    /**
     * Journal de Symfony : erreurs, requêtes, messages de l'application
     */
    case APP = 'app';

    /**
     * Connexions au back-office et prises de contrôle d'un compte
     */
    case AUTH = 'auth';

    /**
     * Créations, modifications et suppressions d'entités
     */
    case DOCTRINE = 'doctrine';

    /**
     * Tâches planifiées : purges du journal des actions et des notifications
     */
    case MAINTENANCE = 'maintenance';
}
