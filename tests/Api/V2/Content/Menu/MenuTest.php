<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de la ressource Menu de l'API v2
 */

namespace App\Tests\Api\V2\Content\Menu;

use App\Api\V2\Resource\Content\Menu\Menu as MenuResource;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Tests\Api\V2\AppApiV2TestCase;

class MenuTest extends AppApiV2TestCase
{
    /**
     * Menu par son id : éléments actifs et enfants
     * @return void
     */
    public function testGetById(): void
    {
        $menu = $this->createMenuAllDataDefault();
        $disabled = $this->createMenuAllDataDefault();
        $disabled->setDisabled(true);
        $this->persistAndFlush($disabled);

        $content = $this->decode($this->requestV2('GET', '/menus/' . $menu->getId() . '?locale=fr'));
        $this->assertMatchesResourceItemJsonSchema(MenuResource::class);
        $this->assertEquals('/api/v2/menus/' . $menu->getId(), $content['@id']);
        $this->assertEquals(MenuPosition::from($menu->getPosition())->getSlug(), $content['position']);

        // 4 éléments de premier niveau dont 1 désactivé, un enfant sous le 3e
        $this->assertCount(3, $content['elements']);
        $this->assertEquals('enfant', $content['elements'][2]['children'][0]['label']);
        $this->assertEquals(
            ['@type', 'id', 'label', 'target', 'url', 'pageSlug', 'pageCategory', 'position', 'layout', 'children'],
            array_keys($content['elements'][0]),
        );
        $positions = array_column($content['elements'], 'position');
        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions);

        $this->assertProblem($this->requestV2('GET', '/menus/' . $disabled->getId()), 404);
        $this->assertProblem($this->requestV2('GET', '/menus/999999999'), 404);
    }

    /**
     * Mise en page propre à un élément : renvoyée au premier niveau d'un menu déroulant du haut de page, null pour un
     * sous-élément, un menu latéral escamotable ou un menu du pied de page
     * @return void
     */
    public function testElementLayout(): void
    {
        $layout = MenuType::HEADER_MENU_DEROULANT_BIG_MENU_3_COLONNES;
        $expected = [
            [MenuPosition::POSITION_HEADER, MenuType::HEADER_MENU_DEROULANT, $layout->getSlug()],
            [MenuPosition::POSITION_HEADER, MenuType::HEADER_SIDE_BAR, null],
            [MenuPosition::POSITION_FOOTER, MenuType::FOOTER_COLONNES, null],
        ];
        foreach ($expected as [$position, $type, $slug]) {
            $menu = $this->createMenu(
                customData: ['disabled' => false, 'position' => $position->value, 'type' => $type->value],
            );
            $top = $this->createMenuElement($menu, customData: ['disabled' => false, 'layout' => $layout->value]);
            $child = $this->createMenuElement(
                $menu,
                $top,
                customData: ['disabled' => false, 'layout' => $layout->value],
            );
            foreach ([$top, $child] as $element) {
                foreach ($this->locales as $locale) {
                    $this->createMenuElementTranslation($element, ['locale' => $locale]);
                }
            }
            $this->em->clear();

            $content = $this->decode($this->requestV2('GET', '/menus/' . $menu->getId() . '?locale=fr'));
            $this->assertMatchesResourceItemJsonSchema(MenuResource::class);
            $this->assertSame($slug, $content['elements'][0]['layout'], $type->name);
            $this->assertNull($content['elements'][0]['children'][0]['layout'], $type->name);
        }
    }

    /**
     * Élément lié à une page non publiée : masqué, son slug n'est pas exposé
     * @return void
     */
    public function testElementOfUnpublishedPage(): void
    {
        $menu = $this->createMenu(customData: ['disabled' => false]);
        $published = $this->createPageAllDataDefault();
        $draft = $this->createPageAllDataDefault();
        $draft->setStatus(PageStatus::DRAFT->value);
        $this->persistAndFlush($draft);
        foreach ([$published, $draft] as $page) {
            $element = $this->createMenuElement($menu, page: $page, customData: ['disabled' => false]);
            foreach ($this->locales as $locale) {
                $this->createMenuElementTranslation($element, ['locale' => $locale]);
            }
        }
        $this->em->clear();

        $content = $this->decode($this->requestV2('GET', '/menus/' . $menu->getId() . '?locale=fr'));
        $this->assertCount(1, $content['elements']);
        $this->assertEquals(
            $published->getPageTranslationByLocale('fr')->getUrl(),
            $content['elements'][0]['pageSlug'],
        );
    }

    /**
     * Menus d'une page, filtrés par position
     * @return void
     */
    public function testCollectionByPage(): void
    {
        $page = $this->createPageAllDataDefault();
        $menu = $this->createMenuAllDataDefault();
        $page->addMenu($menu);
        $this->persistAndFlush($page);
        $slug = $page->getPageTranslationByLocale('fr')->getUrl();
        $position = MenuPosition::from($menu->getPosition())->getSlug();

        $content = $this->decode($this->requestV2('GET', '/menus?page=' . $slug));
        $this->assertMatchesResourceCollectionJsonSchema(MenuResource::class);
        $this->assertContains($menu->getId(), array_column($content['member'], 'id'));

        $content = $this->decode($this->requestV2('GET', '/menus?page=' . $slug . '&position=' . $position));
        foreach ($content['member'] as $member) {
            $this->assertEquals($position, $member['position']);
        }
        $this->assertContains($menu->getId(), array_column($content['member'], 'id'));

        $this->assertProblem($this->requestV2('GET', '/menus?page=page-inexistante'), 404);
        $this->assertEquals(422, $this->requestV2('GET', '/menus')->getStatusCode());
        $this->assertEquals(422, $this->requestV2('GET', '/menus?page=' . $slug . '&position=top')->getStatusCode());
    }
}
