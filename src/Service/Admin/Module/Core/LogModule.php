<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.3
 * Module des logs : fichiers de log, journal des actions et tâches en arrière-plan
 */

namespace App\Service\Admin\Module\Core;

use App\Enum\Admin\Module\CoreModuleId;
use App\Service\Admin\Module\AdminMenuItem;
use App\Service\Admin\Module\AdminModule;
use App\Service\Admin\Module\AdminModuleInterface;
use App\Service\Admin\Module\AsAdminModule;

use function Symfony\Component\Translation\t;

#[AsAdminModule]
final class LogModule implements AdminModuleInterface
{
    /**
     * Identifiant du module
     * @var string
     */
    public const string ID = CoreModuleId::LOG->value;

    /**
     * @return AdminModule
     */
    public function getDefinition(): AdminModule
    {
        return new AdminModule(
            id: self::ID,
            role: 'ROLE_SUPER_ADMIN',
            label: t('admin_module.module.log.label', domain: 'admin_module'),
            description: t('admin_module.module.log.description', domain: 'admin_module'),
        );
    }

    /**
     * @return AdminMenuItem[]
     */
    public function getMenuItems(): array
    {
        return [
            new AdminMenuItem(
                id: self::ID,
                label: t('admin_module.menu.log.label', domain: 'admin_module'),
                icon: 'M10 3v4a1 1 0 0 1-1 1H5m4 8h6m-6-4h6m4-8v16a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V7.914a1 1 0 0 1 .293-.707l3.914-3.914A1 1 0 0 1 9.914 3H18a1 1 0 0 1 1 1Z',
                parent: CoreMenu::SYSTEM,
                position: 70,
            ),
            new AdminMenuItem(
                id: 'log_index',
                label: t('admin_module.menu.log_index.label', domain: 'admin_module'),
                icon: 'M10 3v4a1 1 0 0 1-1 1H5m4 8h6m-6-4h6m4-8v16a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V7.914a1 1 0 0 1 .293-.707l3.914-3.914A1 1 0 0 1 9.914 3H18a1 1 0 0 1 1 1Z',
                parent: self::ID,
                position: 10,
                route: 'log_index',
                path: 'logs',
                operation: 'admin_log_file_get_collection',
            ),
            new AdminMenuItem(
                id: 'log_actions',
                label: t('admin_module.menu.log_actions.label', domain: 'admin_module'),
                icon: 'M12 8v4l3 3m6-3a9 9 0 1 1-9-9c2.5 0 4.8 1 6.4 2.6M21 3v5h-5',
                parent: self::ID,
                position: 20,
                route: 'log_actions',
                path: 'logs/actions',
                operation: 'admin_action_log_get_collection',
            ),
            new AdminMenuItem(
                id: 'log_tasks',
                label: t('admin_module.menu.log_tasks.label', domain: 'admin_module'),
                icon: 'M10 6h10M10 12h10M10 18h10M4 6l1 1 2-2M4 12l1 1 2-2M4 18l1 1 2-2',
                parent: self::ID,
                position: 30,
                route: 'log_tasks',
                path: 'logs/tasks',
                operation: 'admin_background_task_get_collection',
            ),
        ];
    }
}
