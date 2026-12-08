<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module des notifications de l'utilisateur connecté, ouvert à tout utilisateur du back-office
 */

namespace App\Service\Admin\Module\Core;

use App\Enum\Admin\Module\CoreModuleId;
use App\Service\Admin\Module\AdminMenuItem;
use App\Service\Admin\Module\AdminModule;
use App\Service\Admin\Module\AdminModuleInterface;
use App\Service\Admin\Module\AsAdminModule;

use function Symfony\Component\Translation\t;

#[AsAdminModule]
final class NotificationModule implements AdminModuleInterface
{
    /**
     * Identifiant du module
     * @var string
     */
    public const string ID = CoreModuleId::NOTIFICATION->value;

    /**
     * @return AdminModule
     */
    public function getDefinition(): AdminModule
    {
        return new AdminModule(
            id: self::ID,
            role: 'ROLE_USER',
            label: t('admin_module.module.notification.label', domain: 'admin_module'),
            description: t('admin_module.module.notification.description', domain: 'admin_module'),
            locked: true,
            routePrefixes: ['admin_notification_'],
        );
    }

    /**
     * Entrée cachée : l'écran s'ouvre par la cloche de l'en-tête, l'entrée donne son titre au fil d'Ariane
     * @return AdminMenuItem[]
     */
    public function getMenuItems(): array
    {
        return [
            new AdminMenuItem(
                id: self::ID,
                label: t('admin_module.menu.notification.label', domain: 'admin_module'),
                icon: 'M12 5.365V3m0 2.365a5.338 5.338 0 0 1 5.133 5.368v1.8c0 2.386 1.867 2.982 1.867 4.175 0 .593 0 1.193-.538 1.193H5.538c-.538 0-.538-.6-.538-1.193 0-1.193 1.867-1.789 1.867-4.175v-1.8A5.338 5.338 0 0 1 12 5.365ZM8.733 18c.094.852.306 1.54.944 2.112a3.48 3.48 0 0 0 4.646 0c.638-.572 1.236-1.8 1.236-2.112h-6.826Z',
                position: 20,
                route: 'notifications',
                path: 'notifications',
                operation: 'admin_notification_get_collection',
                hidden: true,
            ),
        ];
    }
}
