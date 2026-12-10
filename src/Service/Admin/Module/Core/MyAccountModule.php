<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Module des pages personnelles de chaque utilisateur (compte, options, mot de passe), sans entrée visible
 */

namespace App\Service\Admin\Module\Core;

use App\Enum\Admin\Global\SvgIcon;
use App\Enum\Admin\Module\CoreModuleId;
use App\Service\Admin\Module\AdminMenuItem;
use App\Service\Admin\Module\AdminModule;
use App\Service\Admin\Module\AdminModuleInterface;
use App\Service\Admin\Module\AsAdminModule;

use function Symfony\Component\Translation\t;

#[AsAdminModule]
final class MyAccountModule implements AdminModuleInterface
{
    /**
     * Identifiant du module
     * @var string
     */
    public const string ID = CoreModuleId::MY_ACCOUNT->value;

    /**
     * Icône de l'entrée Mon compte
     * @var string
     */
    private const string ICON = 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0 0a8.949 8.949 0 0 0 4.951-1.488A3.987 3.987 0 0 0 13 16h-2a3.987 3.987 0 0 0-3.951 3.512A8.948 8.948 0 0 0 12 21Zm3-11a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z';

    /**
     * Routes du module, exclues du module des utilisateurs
     * @var string[]
     */
    public const array ROUTES = [
        'admin_user_my_option',
        'admin_user_ajax_update_my_option',
        'admin_user_my_account',
        'admin_user_delete_avatar',
        'admin_user_change_my_password',
        'admin_user_self_disabled',
        'admin_user_self_delete',
        'admin_user_update_user_data',
    ];

    /**
     * @return AdminModule
     */
    public function getDefinition(): AdminModule
    {
        return new AdminModule(
            id: self::ID,
            role: 'ROLE_USER',
            label: t('admin_module.module.my_account.label', domain: 'admin_module'),
            description: t('admin_module.module.my_account.description', domain: 'admin_module'),
            locked: true,
            routePrefixes: self::ROUTES,
        );
    }

    /**
     * Entrées cachées : les écrans s'ouvrent par le menu utilisateur, les entrées donnent leur titre au fil d'Ariane
     * @return AdminMenuItem[]
     */
    public function getMenuItems(): array
    {
        return [
            new AdminMenuItem(
                id: 'account_index',
                label: t('admin_module.menu.account_index.label', domain: 'admin_module'),
                icon: self::ICON,
                position: 30,
                route: 'account_index',
                path: 'account',
                operation: 'admin_account_get',
                hidden: true,
            ),
            new AdminMenuItem(
                id: 'account_options',
                label: t('admin_module.menu.account_options.label', domain: 'admin_module'),
                icon: SvgIcon::SLIDERS->value,
                parent: 'account_index',
                position: 10,
                route: 'account_options',
                path: 'account/options',
                operation: 'admin_user_option_get_collection',
                hidden: true,
            ),
        ];
    }
}
