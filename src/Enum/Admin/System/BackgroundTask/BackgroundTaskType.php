<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Nature d'une tâche en arrière-plan
 */

namespace App\Enum\Admin\System\BackgroundTask;

use App\Enum\Trait\EnumSlugTrait;
use Symfony\Component\Translation\TranslatableMessage;

use function Symfony\Component\Translation\t;

enum BackgroundTaskType: string
{
    use EnumSlugTrait;

    case EMAIL = 'email';

    case DATABASE_BACKUP = 'database_backup';

    case ACTION_LOG_PURGE = 'action_log_purge';

    case NOTIFICATION_PURGE = 'notification_purge';

    /**
     * Purge de l'historique des tâches
     */
    case BACKGROUND_TASK_PURGE = 'background_task_purge';

    /**
     * Message d'un projet, sans type connu
     */
    case OTHER = 'other';

    /**
     * Nom de la tâche
     * @return TranslatableMessage
     */
    public function label(): TranslatableMessage
    {
        return match ($this) {
            self::EMAIL => t('log.task_type.email', domain: 'log'),
            self::DATABASE_BACKUP => t('log.task_type.database_backup', domain: 'log'),
            self::ACTION_LOG_PURGE => t('log.task_type.action_log_purge', domain: 'log'),
            self::NOTIFICATION_PURGE => t('log.task_type.notification_purge', domain: 'log'),
            self::BACKGROUND_TASK_PURGE => t('log.task_type.background_task_purge', domain: 'log'),
            self::OTHER => t('log.task_type.other', domain: 'log'),
        };
    }
}
