<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Niveau d'une ligne de log, noms de Monolog en minuscules
 */

namespace App\Enum\Admin\System\Log;

use App\Enum\Trait\EnumSlugTrait;

enum LogLevel: string
{
    use EnumSlugTrait;

    case EMERGENCY = 'emergency';
    case ALERT = 'alert';
    case CRITICAL = 'critical';
    case ERROR = 'error';
    case WARNING = 'warning';
    case NOTICE = 'notice';
    case INFO = 'info';
    case DEBUG = 'debug';

    /**
     * Groupe affiché par le filtre de niveau
     * @return LogLevelGroup
     */
    public function getGroup(): LogLevelGroup
    {
        return match ($this) {
            self::EMERGENCY, self::ALERT, self::CRITICAL, self::ERROR => LogLevelGroup::ERROR,
            self::WARNING => LogLevelGroup::WARNING,
            self::NOTICE, self::INFO => LogLevelGroup::INFO,
            self::DEBUG => LogLevelGroup::DEBUG,
        };
    }
}
