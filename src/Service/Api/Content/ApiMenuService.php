<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Service pour les menus via API
 */

namespace App\Service\Api\Content;

use App\Entity\Admin\Content\Menu\Menu;
use App\Service\Api\AppApiService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiMenuService extends AppApiService
{
    /**
     * Retourne un menu actif en fonction de son id
     * @param int $id
     * @return Menu|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findActiveMenu(int $id): ?Menu
    {
        /** @var Menu|null $menu */
        $menu = $this->findOneByCriteria(Menu::class, ['id' => $id, 'disabled' => false]);
        return $menu;
    }
}
