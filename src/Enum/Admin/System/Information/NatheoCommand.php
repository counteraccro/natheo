<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Commandes à lancer sur le serveur pour faire tourner Nathéo, indexées par leur ligne de commande
 */

namespace App\Enum\Admin\System\Information;

use Symfony\Component\Translation\TranslatableMessage;

use function Symfony\Component\Translation\t;

enum NatheoCommand: string
{
    case INSTALL = 'natheo:install';

    case MIGRATIONS_MIGRATE = 'doctrine:migrations:migrate';

    case MESSENGER_CONSUME = 'messenger:consume async';

    case ACTION_LOG_PURGE = 'natheo:action-log:purge';

    case NOTIFICATION_PURGE = 'natheo:notification:purge';

    case BACKGROUND_TASK_PURGE = 'natheo:background-task:purge';

    case TRANSLATIONS_UPDATE = 'natheo:translations:update';

    case INSTALL_TEST_DATABASE = 'natheo:install-bdd-test';

    /**
     * Rôle de la commande
     * @return TranslatableMessage
     */
    public function description(): TranslatableMessage
    {
        return match ($this) {
            self::INSTALL => t('info.command_role.install', domain: 'info'),
            self::MIGRATIONS_MIGRATE => t('info.command_role.migrations_migrate', domain: 'info'),
            self::MESSENGER_CONSUME => t('info.command_role.messenger_consume', domain: 'info'),
            self::ACTION_LOG_PURGE => t('info.command_role.action_log_purge', domain: 'info'),
            self::NOTIFICATION_PURGE => t('info.command_role.notification_purge', domain: 'info'),
            self::BACKGROUND_TASK_PURGE => t('info.command_role.background_task_purge', domain: 'info'),
            self::TRANSLATIONS_UPDATE => t('info.command_role.translations_update', domain: 'info'),
            self::INSTALL_TEST_DATABASE => t('info.command_role.install_test_database', domain: 'info'),
        };
    }

    /**
     * @return NatheoCommandUsage
     */
    public function usage(): NatheoCommandUsage
    {
        return match ($this) {
            self::INSTALL => NatheoCommandUsage::INSTALL,
            self::MIGRATIONS_MIGRATE => NatheoCommandUsage::UPDATE,
            self::MESSENGER_CONSUME => NatheoCommandUsage::WORKER,
            self::ACTION_LOG_PURGE,
            self::NOTIFICATION_PURGE,
            self::BACKGROUND_TASK_PURGE
                => NatheoCommandUsage::SCHEDULE,
            self::TRANSLATIONS_UPDATE, self::INSTALL_TEST_DATABASE => NatheoCommandUsage::DEVELOPMENT,
        };
    }
}
