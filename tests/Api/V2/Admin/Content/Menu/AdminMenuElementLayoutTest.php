<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de la mise en page du sous-menu d'un élément (layout de POST, PATCH et de l'arbre d'un menu)
 */

namespace App\Tests\Api\V2\Admin\Content\Menu;

use App\Api\V2\Resource\Admin\Content\Menu\AdminMenu;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenuElement;
use App\Entity\Admin\Content\Menu\MenuElement;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;

class AdminMenuElementLayoutTest extends AdminMenuTestCase
{
    /**
     * Choisie à la création, lue dans l'arbre, remise à celle du menu par null ; la version de l'élément change
     * @return void
     */
    public function testWriteAndRead(): void
    {
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');
        $menuPath = '/admin/menus/' . $menu->getId();

        $response = $this->requestV2(
            'POST',
            '/admin/menu_elements',
            body: [
                'menu' => '/api/v2' . $menuPath,
                'layout' => 'header_menu_deroulant_big_menu_2_colonnes',
                'link' => 'none',
                'translations' => $this->elementTranslations('Services', '/ignore'),
            ],
            headers: $headers,
        );
        $this->assertEquals(201, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminMenuElement::class);
        $element = $this->decode($response);
        $this->assertSame('header_menu_deroulant_big_menu_2_colonnes', $element['layout']);

        $tree = $this->decode($this->requestV2('GET', $menuPath, headers: $headers));
        $this->assertMatchesResourceItemJsonSchema(AdminMenu::class);
        $this->assertSame('header_menu_deroulant_big_menu_2_colonnes', $tree['elements'][0]['layout']);
        $version = $tree['elements'][0]['version'];

        $path = '/admin/menu_elements/' . $element['id'];
        $patched = $this->decode(
            $this->requestV2(
                'PATCH',
                $path,
                body: ['layout' => 'header_menu_deroulant'],
                headers: [...$headers, 'If-Match' => $version],
            ),
        );
        $this->assertSame('header_menu_deroulant', $patched['layout']);

        $kept = $this->decode($this->requestV2('PATCH', $path, body: ['target' => '_blank'], headers: $headers));
        $this->assertSame('header_menu_deroulant', $kept['layout']);

        $reset = $this->decode($this->requestV2('PATCH', $path, body: ['layout' => null], headers: $headers));
        $this->assertNull($reset['layout']);
        $this->assertNull($this->reload(MenuElement::class, $element['id'])->getLayout());

        $tree = $this->decode($this->requestV2('GET', $menuPath, headers: $headers));
        $this->assertNotSame($version, $tree['elements'][0]['version']);
    }

    /**
     * Valeur inconnue ou hors des mises en page de sous-menu, sous-élément, menu hors du haut de page : 422
     * @return void
     */
    public function testValidation(): void
    {
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');
        $footer = $this->createNamedMenu($user, 'Pied', [
            'position' => MenuPosition::POSITION_FOOTER->value,
            'type' => MenuType::FOOTER_COLONNES->value,
        ]);
        $top = $this->createLabelledElement($menu, 'Haut', 1);
        $child = $this->createLabelledElement($menu, 'Enfant', 1, $top);
        $translations = $this->elementTranslations('A', '/a');

        $cases = [
            'menu.error.layout_level' => [
                'menu' => '/api/v2/admin/menus/' . $menu->getId(),
                'parent' => '/api/v2/admin/menu_elements/' . $top->getId(),
            ],
            'menu.error.layout_position' => ['menu' => '/api/v2/admin/menus/' . $footer->getId()],
        ];
        foreach ($cases as $key => $body) {
            $content = $this->assertProblem(
                $this->requestV2(
                    'POST',
                    '/admin/menu_elements',
                    body: [...$body, 'layout' => 'header_menu_deroulant', 'translations' => $translations],
                    headers: $headers,
                ),
                422,
            );
            $this->assertSame('layout', $content['violations'][0]['propertyPath'], $key);
            $this->assertSame($this->translator->trans($key, [], 'menu'), $content['violations'][0]['message']);
        }

        foreach (['header_side_bar', 'footer_colonnes', 'inconnu'] as $layout) {
            $content = $this->assertProblem(
                $this->requestV2(
                    'POST',
                    '/admin/menu_elements',
                    body: [
                        'menu' => '/api/v2/admin/menus/' . $menu->getId(),
                        'layout' => $layout,
                        'translations' => $translations,
                    ],
                    headers: $headers,
                ),
                422,
            );
            $this->assertSame('layout', $content['violations'][0]['propertyPath'], $layout);
        }

        $childPath = '/admin/menu_elements/' . $child->getId();
        $this->assertProblem(
            $this->requestV2('PATCH', $childPath, body: ['layout' => 'header_menu_deroulant'], headers: $headers),
            422,
        );
        $moved = $this->decode(
            $this->requestV2(
                'PATCH',
                $childPath,
                body: ['parent' => null, 'layout' => 'header_menu_deroulant'],
                headers: $headers,
            ),
        );
        $this->assertSame([null, 'header_menu_deroulant'], [$moved['parent'], $moved['layout']]);

        $topPath = '/admin/menu_elements/' . $top->getId();
        $this->assertProblem(
            $this->requestV2(
                'PATCH',
                $topPath,
                body: ['parent' => '/api/v2' . $childPath, 'layout' => 'header_menu_deroulant'],
                headers: $headers,
            ),
            422,
        );
    }

    /**
     * Gardée en base sans être renvoyée quand l'élément passe sous un autre ou quand le menu devient latéral
     * escamotable, de nouveau renvoyée au retour
     * @return void
     */
    public function testKeptWhenNotApplied(): void
    {
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');
        $first = $this->createLabelledElement($menu, 'Premier', 1);
        $second = $this->createLabelledElement($menu, 'Second', 2);
        $second->setLayout(MenuType::HEADER_MENU_DEROULANT_BIG_MENU->value);
        $this->persistAndFlush($second);
        $path = '/admin/menu_elements/' . $second->getId();

        $moved = $this->decode(
            $this->requestV2(
                'PATCH',
                $path,
                body: ['parent' => '/api/v2/admin/menu_elements/' . $first->getId()],
                headers: $headers,
            ),
        );
        $this->assertNull($moved['layout']);
        $this->assertSame(
            MenuType::HEADER_MENU_DEROULANT_BIG_MENU->value,
            $this->reload(MenuElement::class, $second->getId())->getLayout(),
        );

        $back = $this->decode($this->requestV2('PATCH', $path, body: ['parent' => null], headers: $headers));
        $this->assertSame('header_menu_deroulant_big_menu', $back['layout']);

        $menuPath = '/admin/menus/' . $menu->getId();
        $this->requestV2('PATCH', $menuPath, body: ['type' => 'header_side_bar'], headers: $headers);
        $tree = $this->decode($this->requestV2('GET', $menuPath, headers: $headers));
        $this->assertSame([null, null], array_column($tree['elements'], 'layout'));
    }
}
