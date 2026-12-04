<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de POST /admin/menus
 */

namespace App\Tests\Api\V2\Admin\Content\Menu;

use App\Api\V2\Resource\Admin\Content\Menu\AdminMenu;
use App\Entity\Admin\Content\Menu\Menu;

class AdminMenuPostTest extends AdminMenuTestCase
{
    /**
     * Menu créé vide, au nom de l'utilisateur ; un menu par défaut retire le défaut des autres menus de sa position
     * @return void
     */
    public function testPost(): void
    {
        $headers = $this->contributorHeaders($user);
        $previous = $this->createNamedMenu(null, 'Ancien', ['defaultMenu' => true]);

        $response = $this->requestV2(
            'POST',
            '/admin/menus',
            body: ['name' => ' Principal ', 'position' => 'header', 'type' => 'header_side_bar', 'defaultMenu' => true],
            headers: $headers,
        );
        $this->assertEquals(201, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminMenu::class);
        $content = $this->decode($response);
        $this->assertSame(
            ['Principal', 'header', 'header_side_bar', true, false, [], $user->getLogin()],
            [
                $content['name'],
                $content['position'],
                $content['type'],
                $content['defaultMenu'],
                $content['disabled'],
                $content['elements'],
                $content['author']['login'],
            ],
        );

        $this->assertFalse($this->reload(Menu::class, $previous->getId())->isDefaultMenu());
        $this->assertSame(
            [
                ['update', 'AdminMenu', (string) $previous->getId(), 'Ancien'],
                ['create', 'AdminMenu', (string) $content['id'], 'Principal'],
            ],
            $this->logs(),
        );
    }

    /**
     * Nom vide ou trop long, position ou type inconnu, type d'une autre position, défaut et désactivé ensemble
     * @return void
     */
    public function testValidation(): void
    {
        $headers = $this->contributorHeaders();
        $cases = [
            'name' => ['name' => ' ', 'position' => 'header', 'type' => 'header_side_bar'],
            'name ' => ['name' => str_repeat('a', 256), 'position' => 'header', 'type' => 'header_side_bar'],
            'position' => ['name' => 'Menu', 'position' => 'top', 'type' => 'header_side_bar'],
            'type' => ['name' => 'Menu', 'position' => 'footer', 'type' => 'header_side_bar'],
            'defaultMenu' => [
                'name' => 'Menu',
                'position' => 'header',
                'type' => 'header_side_bar',
                'defaultMenu' => true,
                'disabled' => true,
            ],
        ];
        foreach ($cases as $path => $body) {
            $content = $this->assertProblem(
                $this->requestV2('POST', '/admin/menus', body: $body, headers: $headers),
                422,
            );
            $this->assertSame(trim($path), $content['violations'][0]['propertyPath'], $path);
        }
        $this->assertSame([], $this->logs());
    }
}
