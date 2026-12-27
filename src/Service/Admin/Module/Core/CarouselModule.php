<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module des carrousels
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
final class CarouselModule implements AdminModuleInterface
{
    /**
     * Identifiant du module
     * @var string
     */
    public const string ID = CoreModuleId::CAROUSEL->value;

    /**
     * @return AdminModule
     */
    public function getDefinition(): AdminModule
    {
        return new AdminModule(
            id: self::ID,
            role: 'ROLE_CONTRIBUTEUR',
            label: t('admin_module.module.carousel.label', domain: 'admin_module'),
            description: t('admin_module.module.carousel.description', domain: 'admin_module'),
            routePrefixes: ['admin_carousel_'],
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
                label: t('admin_module.menu.carousel.label', domain: 'admin_module'),
                icon: 'm3 16 5-7 6 6.5m6.5 2.5L16 13l-4.286 6M14 10h.01M4 19h16a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1Z',
                parent: CoreMenu::CONTENT,
                position: 70,
            ),
            new AdminMenuItem(
                id: 'carousel_index',
                label: t('admin_module.menu.carousel_index.label', domain: 'admin_module'),
                icon: SvgIcon::LIST->value,
                parent: self::ID,
                position: 10,
                route: 'carousel_index',
                path: 'carousels',
                operation: 'admin_carousel_get_collection',
            ),
            new AdminMenuItem(
                id: 'carousel_new',
                label: t('admin_module.menu.carousel_new.label', domain: 'admin_module'),
                icon: SvgIcon::PLUS->value,
                parent: self::ID,
                position: 20,
                route: 'carousel_new',
                path: 'carousels/new',
                shortcut: true,
                operation: 'admin_carousel_post',
            ),
        ];
    }
}
