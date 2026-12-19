<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ce qui a traité une tâche en arrière-plan
 */

namespace App\Enum\Admin\System\BackgroundTask;

use App\Enum\Trait\EnumSlugTrait;

enum BackgroundTaskSource: string
{
    use EnumSlugTrait;

    /**
     * Commande lancée sur le serveur
     */
    case COMMAND = 'command';

    /**
     * Visite du site ou du back-office
     */
    case VISIT = 'visit';
}
