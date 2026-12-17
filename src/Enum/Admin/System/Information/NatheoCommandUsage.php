<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Moment où une commande de Nathéo est lancée sur le serveur
 */

namespace App\Enum\Admin\System\Information;

use App\Enum\Trait\EnumSlugTrait;

enum NatheoCommandUsage
{
    use EnumSlugTrait;

    /**
     * Tâche planifiée une fois par jour (cron)
     */
    case SCHEDULE;

    /**
     * Processus lancé en continu
     */
    case WORKER;

    /**
     * Après chaque mise à jour de Nathéo
     */
    case UPDATE;

    /**
     * À l'installation du site
     */
    case INSTALL;

    /**
     * Sur un poste de développement
     */
    case DEVELOPMENT;
}
