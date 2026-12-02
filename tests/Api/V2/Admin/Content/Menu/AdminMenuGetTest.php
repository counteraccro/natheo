<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de GET /admin/menus/{id} et de GET /admin/menu_elements/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Menu;

use App\Api\V2\Resource\Admin\Content\Menu\AdminMenu;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenuElement;
use App\Enum\Admin\Content\Page\PageStatus;

class AdminMenuGetTest extends AdminMenuTestCase
{
    /**
     * Arbre complet à trois niveaux, page liée ou lien externe, pages qui affichent le menu
     * @return void
     */
    public function testGet(): void
    {
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');
        $home = $this->createTitledPage(null, 'Accueil');
        $draft = $this->createTitledPage($user, 'Brouillon', ['status' => PageStatus::DRAFT->value]);
        $second = $this->createLabelledElement($menu, 'Contact', 2);
        $first = $this->createLabelledElement($menu, 'Accueil', 1, page: $home);
        $child = $this->createLabelledElement($menu, 'Équipe', 1, $second, disabled: true);
        $this->createLabelledElement($menu, 'Histoire', 1, $child);
        $this->createPageMenu($home, $menu);
        $this->createPageMenu($draft, $menu);

        $response = $this->requestV2('GET', '/admin/menus/' . $menu->getId(), headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminMenu::class);
        $this->assertNotNull($response->headers->get('ETag'));
        $content = $this->decode($response);
        $this->assertSame([4, 2], [$content['elementCount'], $content['pageCount']]);

        [$homeItem, $contactItem] = $content['elements'];
        $this->assertSame([$first->getId(), $second->getId()], [$homeItem['id'], $contactItem['id']]);
        $this->assertSame('/api/v2/admin/menu_elements/' . $first->getId(), $homeItem['@id']);
        $this->assertSame(['Accueil', 1, '_self'], [$homeItem['label'], $homeItem['position'], $homeItem['target']]);
        $this->assertSame(['fr', 'en', 'es'], array_column($homeItem['translations'], 'locale'));
        $this->assertNull($homeItem['translations'][0]['url']);
        $this->assertSame(
            [$home->getId(), 'Accueil', 'publish', false, 'page', ['accueil', 'accueil-en', 'accueil-es']],
            [
                $homeItem['page']['id'],
                $homeItem['page']['title'],
                $homeItem['page']['status'],
                $homeItem['page']['disabled'],
                $homeItem['page']['category'],
                array_column($homeItem['page']['translations'], 'slug'),
            ],
        );
        $this->assertArrayNotHasKey('parent', $homeItem);
        $elementResponse = $this->requestV2('GET', '/admin/menu_elements/' . $first->getId(), headers: $headers);
        $this->assertSame($elementResponse->headers->get('ETag'), $homeItem['version']);

        $this->assertNull($contactItem['page']);
        $this->assertSame('/contact', $contactItem['translations'][0]['url']);
        $this->assertTrue($contactItem['children'][0]['disabled']);
        $this->assertSame('Histoire', $contactItem['children'][0]['children'][0]['label']);

        $this->assertSame(
            [[$home->getId(), 'Accueil', 'publish', false], [$draft->getId(), 'Brouillon', 'draft', true]],
            array_map(
                fn(array $page) => [$page['id'], $page['title'], $page['status'], $page['permissions']['edit']],
                $content['pages'],
            ),
        );

        $path = '/admin/menus/' . $menu->getId() . '?locale=en';
        $homeItem = $this->decode($this->requestV2('GET', $path, headers: $headers))['elements'][0];
        $this->assertSame(['Accueil en', 'Accueil en'], [$homeItem['label'], $homeItem['page']['title']]);

        $this->assertProblem($this->requestV2('GET', '/admin/menus/999999999', headers: $headers), 404);
    }

    /**
     * Un élément seul porte son menu, son parent et les droits du menu
     * @return void
     */
    public function testElement(): void
    {
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');
        $parent = $this->createLabelledElement($menu, 'Contact', 1);
        $child = $this->createLabelledElement($menu, 'Équipe', 1, $parent);

        $response = $this->requestV2('GET', '/admin/menu_elements/' . $child->getId(), headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminMenuElement::class);
        $this->assertNotNull($response->headers->get('ETag'));
        $content = $this->decode($response);
        $this->assertSame(
            ['/api/v2/admin/menus/' . $menu->getId(), '/api/v2/admin/menu_elements/' . $parent->getId(), true],
            [$content['menu'], $content['parent'], $content['permissions']['edit']],
        );
        $this->assertArrayNotHasKey('children', $content);
        $this->assertArrayNotHasKey('version', $content);

        $content = $this->decode(
            $this->requestV2('GET', '/admin/menu_elements/' . $parent->getId(), headers: $headers),
        );
        $this->assertNull($content['parent']);
        $this->assertProblem($this->requestV2('GET', '/admin/menu_elements/999999999', headers: $headers), 404);
    }
}
