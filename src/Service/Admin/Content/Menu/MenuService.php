<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Service sur le menu
 */

namespace App\Service\Admin\Content\Menu;

use App\Entity\Admin\Content\Menu\Menu;
use App\Service\Admin\AppAdminService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class MenuService extends AppAdminService
{
    /**
     * Retourne sous la forme id => [nom menu, disabled ou enabled], la liste des menus disponibles
     * @return array
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getListMenus(): array
    {
        $return = [];
        $menus = $this->findBy(Menu::class);
        foreach ($menus as $menu) {
            $return[$menu->getId()] = [
                'id' => $menu->getId(),
                'name' => $menu->getName(),
                'disabled' => $menu->isDisabled(),
                'position' => $menu->getPosition(),
            ];
        }
        return $return;
    }
}
