<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test Class MenuPopulate
 */

namespace App\Tests\Populate\Admin\Content\Menu;

use App\Entity\Admin\Content\Menu\Menu;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use App\Service\Admin\Content\Menu\MenuService;
use App\Tests\AppWebTestCase;
use App\Populate\Admin\Content\Menu\MenuPopulate;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class MenuPopulateTest extends AppWebTestCase
{
    /**
     * Test méthode populate()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testPopulate(): void
    {
        $menu = $this->createMenu();

        $data = [
            'id' => $menu->getId(),
            'name' => 'Unit-test',
            'type' => MenuType::FOOTER_1_ROW_CENTER->value,
            'position' => MenuPosition::POSITION_FOOTER->value,
            'defaultMenu' => false,
            'disabled' => true,
            'pageMenu' => ['-1'],
            'menuElements' => [
                [
                    'id' => '1',
                    'linkTarget' => '_self',
                    'disabled' => false,
                    'parent' => '',
                    'page' => '',
                    'menuElementTranslations' => [
                        [
                            'id' => 177,
                            'locale' => 'es',
                            'textLink' => 'es- new',
                            'externalLink' => 'http://www.es.com',
                            'link' => '',
                        ],
                        [
                            'id' => 176,
                            'locale' => 'en',
                            'textLink' => 'en- new',
                            'externalLink' => 'http://www.en.com',
                            'link' => '',
                        ],
                        [
                            'id' => 175,
                            'locale' => 'fr',
                            'textLink' => 'fr- new',
                            'externalLink' => 'http://www.fr.com',
                            'link' => '',
                        ],
                    ],
                ],
            ],
        ];

        $menuService = $this->getContainer()->get(MenuService::class);
        $menuPopulate = new MenuPopulate($menu, $data, $menuService);
        $menuPopulate = $menuPopulate->populate()->getMenu();
        $this->assertInstanceOf(Menu::class, $menuPopulate);
        $this->assertEquals($data['id'], $menuPopulate->getId());
        $this->assertEquals($data['name'], $menuPopulate->getName());
        $this->assertEquals($data['type'], $menuPopulate->getType());
        $this->assertEquals($data['position'], $menuPopulate->getPosition());
        $this->assertEquals($data['defaultMenu'], $menuPopulate->isDefaultMenu());
        $this->assertEquals($data['disabled'], $menuPopulate->isDisabled());
        $this->assertTrue($menuPopulate->getPages()->isEmpty());
        $this->assertEquals(1, $menuPopulate->getMenuElements()->count());

        $menuElements = $menuPopulate->getMenuElements()->first();
        $dataMenuElements = $data['menuElements'][0];
        $this->assertEquals(1, $menuElements->getRenderOrder());
        $this->assertEquals($dataMenuElements['linkTarget'], $menuElements->getLinkTarget());
        $this->assertEquals($dataMenuElements['disabled'], $menuElements->isDisabled());
        $this->assertNull($menuElements->getParent());
        $this->assertNull($menuElements->getPage());
        $this->assertEquals(3, $menuElements->getMenuElementTranslations()->count());

        $dataTranslate = $dataMenuElements['menuElementTranslations'][2];
        $translate = $menuElements->getMenuElementTranslationByLocale('fr');
        $this->assertEquals($translate->getLocale(), $dataTranslate['locale']);
        $this->assertEquals($translate->getTextLink(), $dataTranslate['textLink']);
        $this->assertEquals($translate->getExternalLink(), $dataTranslate['externalLink']);
    }

    /**
     * Test méthode populate() : le rang de chaque élément suit l'ordre des données parmi ses frères
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testPopulateRenderOrder(): void
    {
        $menu = $this->createMenu();
        $element = fn(int $id, string $label, array $children = []) => [
            'id' => $id,
            'linkTarget' => '_self',
            'disabled' => false,
            'menuElementTranslations' => [['locale' => 'fr', 'textLink' => $label, 'externalLink' => '#']],
            'children' => $children,
        ];
        $data = [
            'menuElements' => [
                $element(-1, 'premier'),
                $element(-2, 'second', [$element(-3, 'enfant 1'), $element(-4, 'enfant 2')]),
            ],
        ];

        $menuService = $this->getContainer()->get(MenuService::class);
        $menu = (new MenuPopulate($menu, $data, $menuService))->populate()->getMenu();

        $orders = [];
        foreach ($menu->getMenuElements() as $menuElement) {
            $orders[
                $menuElement->getMenuElementTranslationByLocale('fr')->getTextLink()
            ] = $menuElement->getRenderOrder();
        }
        $this->assertSame(['premier' => 1, 'second' => 2, 'enfant 1' => 1, 'enfant 2' => 2], $orders);
    }
}
