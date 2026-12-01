<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de PATCH /admin/menus/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Menu;

use App\Api\V2\Resource\Admin\Content\Menu\AdminMenu;
use App\Entity\Admin\Content\Menu\Menu;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;

class AdminMenuPatchTest extends AdminMenuTestCase
{
    /**
     * Modification partielle, type contrôlé contre la position envoyée ou actuelle, statut tracé disable / enable
     * @return void
     */
    public function testPatch(): void
    {
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');
        $path = '/admin/menus/' . $menu->getId();
        $id = (string) $menu->getId();

        $response = $this->requestV2('PATCH', $path, body: ['name' => 'Haut'], headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminMenu::class);
        $this->assertSame(
            ['Haut', 'header_menu_deroulant'],
            [$this->decode($response)['name'], $this->decode($response)['type']],
        );

        $content = $this->assertProblem(
            $this->requestV2('PATCH', $path, body: ['position' => 'footer'], headers: $headers),
            422,
        );
        $this->assertSame('type', $content['violations'][0]['propertyPath']);
        $this->assertProblem(
            $this->requestV2('PATCH', $path, body: ['type' => 'footer_colonnes'], headers: $headers),
            422,
        );
        $content = $this->decode(
            $this->requestV2(
                'PATCH',
                $path,
                body: ['position' => 'footer', 'type' => 'footer_colonnes'],
                headers: $headers,
            ),
        );
        $this->assertSame(['footer', 'footer_colonnes'], [$content['position'], $content['type']]);

        $this->requestV2('PATCH', $path, body: ['disabled' => true], headers: $headers);
        $this->requestV2('PATCH', $path, body: ['disabled' => false], headers: $headers);
        $this->assertSame(
            [
                ['update', 'AdminMenu', $id, 'Haut'],
                ['update', 'AdminMenu', $id, 'Haut'],
                ['disable', 'AdminMenu', $id, 'Haut'],
                ['enable', 'AdminMenu', $id, 'Haut'],
            ],
            $this->logs(),
        );
    }

    /**
     * Défaut unique par position, retrait accepté, menu par défaut non désactivable, menu désactivé non défini par
     * défaut ; un menu par défaut déplacé retire le défaut de sa nouvelle position
     * @return void
     */
    public function testDefault(): void
    {
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');
        $previous = $this->createNamedMenu(null, 'Ancien', ['defaultMenu' => true]);
        $footer = $this->createNamedMenu(null, 'Pied', [
            'position' => MenuPosition::POSITION_FOOTER->value,
            'type' => MenuType::FOOTER_COLONNES->value,
            'defaultMenu' => true,
        ]);
        $path = '/admin/menus/' . $menu->getId();

        $content = $this->decode($this->requestV2('PATCH', $path, body: ['defaultMenu' => true], headers: $headers));
        $this->assertTrue($content['defaultMenu']);
        $this->assertFalse($this->reload(Menu::class, $previous->getId())->isDefaultMenu());
        $this->assertSame(['update', 'AdminMenu', (string) $previous->getId(), 'Ancien'], $this->logs()[0]);

        $this->assertProblem($this->requestV2('PATCH', $path, body: ['disabled' => true], headers: $headers), 409);
        $this->assertProblem(
            $this->requestV2('PATCH', $path, body: ['defaultMenu' => true, 'disabled' => true], headers: $headers),
            422,
        );

        $content = $this->decode(
            $this->requestV2(
                'PATCH',
                $path,
                body: ['position' => 'footer', 'type' => 'footer_1_row_center'],
                headers: $headers,
            ),
        );
        $this->assertTrue($content['defaultMenu']);
        $this->assertFalse($this->reload(Menu::class, $footer->getId())->isDefaultMenu());

        $content = $this->decode(
            $this->requestV2('PATCH', $path, body: ['defaultMenu' => false, 'disabled' => true], headers: $headers),
        );
        $this->assertSame([false, true], [$content['defaultMenu'], $content['disabled']]);
        $this->assertProblem($this->requestV2('PATCH', $path, body: ['defaultMenu' => true], headers: $headers), 409);
    }

    /**
     * Un contributeur ne modifie pas le menu d'un autre ni un menu sans auteur, un administrateur modifie tout
     * @return void
     */
    public function testRights(): void
    {
        $other = $this->createNamedMenu($this->createUserContributeur(), 'Autre');
        $orphan = $this->createNamedMenu(null, 'Orphelin');
        $headers = $this->contributorHeaders();

        foreach ([$other, $orphan] as $menu) {
            $content = $this->assertProblem(
                $this->requestV2('PATCH', '/admin/menus/' . $menu->getId(), body: ['name' => 'X'], headers: $headers),
                403,
            );
            $this->assertSame($this->translator->trans('menu.error.forbidden', domain: 'menu'), $content['detail']);
        }
        $this->assertProblem(
            $this->requestV2('PATCH', '/admin/menus/999999999', body: ['name' => 'X'], headers: $headers),
            404,
        );

        $response = $this->requestV2(
            'PATCH',
            '/admin/menus/' . $orphan->getId(),
            body: ['name' => 'Repris'],
            headers: $this->adminHeaders(),
        );
        $this->assertEquals(200, $response->getStatusCode());
    }

    /**
     * If-Match périmé : 412 ; une écriture dans l'arbre ne change pas la version du menu
     * @return void
     */
    public function testConcurrency(): void
    {
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');
        $path = '/admin/menus/' . $menu->getId();
        $etag = $this->requestV2('GET', $path, headers: $headers)->headers->get('ETag');

        $this->createLabelledElement($this->reload(Menu::class, $menu->getId()), 'Accueil', 1);
        $this->assertSame($etag, $this->requestV2('GET', $path, headers: $headers)->headers->get('ETag'));

        $response = $this->requestV2(
            'PATCH',
            $path,
            body: ['name' => 'Haut'],
            headers: ['HTTP_IF_MATCH' => $etag, ...$headers],
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertProblem(
            $this->requestV2('PATCH', $path, body: ['name' => 'Bas'], headers: ['HTTP_IF_MATCH' => $etag, ...$headers]),
            412,
        );
    }
}
