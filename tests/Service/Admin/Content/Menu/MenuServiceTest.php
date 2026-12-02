<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test du menu Service
 */

namespace App\Tests\Service\Admin\Content\Menu;

use App\Service\Admin\Content\Menu\MenuService;
use App\Tests\AppWebTestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class MenuServiceTest extends AppWebTestCase
{
    /**
     * @var MenuService $menuService
     */
    private MenuService $menuService;

    public function setUp(): void
    {
        parent::setUp();
        $this->menuService = $this->container->get(MenuService::class);
    }

    /**
     * Test méthode getListMenus()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetListMenus(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->createMenu();
        }
        $menu = $this->createMenu(customData: ['disabled' => false]);

        $result = $this->menuService->getListMenus();
        $this->assertIsArray($result);
        $this->assertCount(11, $result);

        $first = $result[array_key_first($result)];
        $this->assertIsArray($first);
        $this->assertArrayHasKey('name', $first);
        $this->assertArrayHasKey('disabled', $first);
        $this->assertArrayHasKey('id', $first);

        $check = $result[$menu->getId()];
        $this->assertEquals($check['name'], $menu->getName());
        $this->assertEquals($check['disabled'], $menu->isDisabled());
        $this->assertEquals($check['id'], $menu->getId());
    }
}
