<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Groupe de niveaux de log, filtre de la lecture d'un fichier
 */

namespace App\Enum\Admin\System\Log;

use App\Enum\Trait\EnumSlugTrait;

enum LogLevelGroup: string
{
    use EnumSlugTrait;

    /**
     * Urgence, alerte, critique et erreur
     */
    case ERROR = 'error';

    case WARNING = 'warning';

    /**
     * Notice et info
     */
    case INFO = 'info';

    case DEBUG = 'debug';

    /**
     * Niveaux du groupe
     * @return LogLevel[]
     */
    public function getLevels(): array
    {
        return array_values(array_filter(LogLevel::cases(), fn(LogLevel $level) => $level->getGroup() === $this));
    }
}
