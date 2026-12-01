<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de GET /admin/menus et de GET /admin/menu_default_counts
 */

namespace App\Tests\Api\V2\Admin\Content\Menu;

use App\Api\V2\Resource\Admin\Content\Menu\AdminMenu;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenuDefaultCount;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use Doctrine\DBAL\Connection;

class AdminMenuGetCollectionTest extends AdminMenuTestCase
{
    /**
     * Nom, position et type en slugs, compteurs, auteur et droits, sans l'arbre
     * @return void
     */
    public function testCollection(): void
    {
        $headers = $this->contributorHeaders($user);
        $mine = $this->createNamedMenu($user, 'Principal', ['defaultMenu' => true]);
        $other = $this->createNamedMenu(null, 'Pied', [
            'position' => MenuPosition::POSITION_FOOTER->value,
            'type' => MenuType::FOOTER_COLONNES->value,
            'disabled' => true,
        ]);
        $parent = $this->createLabelledElement($mine, 'Accueil', 1);
        $this->createLabelledElement($mine, 'Contact', 1, $parent);
        $this->createPageMenu($this->createTitledPage(null, 'Une page'), $mine);

        $response = $this->requestV2('GET', '/admin/menus', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminMenu::class);
        $content = $this->decode($response);
        $this->assertSame(2, $content['totalItems']);
        $this->assertSame([$other->getId(), $mine->getId()], array_column($content['member'], 'id'));

        [$otherItem, $mineItem] = $content['member'];
        $this->assertSame(
            ['Principal', 'header', 'header_menu_deroulant', true, false, 2, 1, $user->getLogin()],
            [
                $mineItem['name'],
                $mineItem['position'],
                $mineItem['type'],
                $mineItem['defaultMenu'],
                $mineItem['disabled'],
                $mineItem['elementCount'],
                $mineItem['pageCount'],
                $mineItem['author']['login'],
            ],
        );
        $this->assertArrayNotHasKey('elements', $mineItem);
        $this->assertArrayNotHasKey('pages', $mineItem);
        $this->assertTrue($mineItem['permissions']['edit']);
        $this->assertSame(
            ['footer', 'footer_colonnes', null],
            [$otherItem['position'], $otherItem['type'], $otherItem['author']],
        );
        $this->assertFalse($otherItem['permissions']['edit']);
    }

    /**
     * Recherche, tri, statut, auteur, position et pagination
     * @return void
     */
    public function testFilters(): void
    {
        $headers = $this->contributorHeaders($user);
        $alpha = $this->createNamedMenu($user, 'Alpha');
        $beta = $this->createNamedMenu(null, 'beta', ['disabled' => true]);
        $gamma = $this->createNamedMenu($user, 'Gamma', [
            'position' => MenuPosition::POSITION_LEFT->value,
            'type' => MenuType::LEFT_RIGHT_SIDE_BAR->value,
        ]);

        $this->assertSame([$beta->getId()], $this->ids('/admin/menus?search=BET', $headers));
        $this->assertSame(
            [$alpha->getId(), $beta->getId(), $gamma->getId()],
            $this->ids('/admin/menus?order[name]=asc', $headers),
        );
        $this->assertSame($gamma->getId(), $this->ids('/admin/menus?order[position]=desc', $headers)[0]);
        $this->assertSame([$beta->getId()], $this->ids('/admin/menus?status=disabled', $headers));
        $this->assertSame([$gamma->getId(), $alpha->getId()], $this->ids('/admin/menus?author=me', $headers));
        $this->assertSame([$gamma->getId()], $this->ids('/admin/menus?position=left', $headers));
        $this->assertSame([$beta->getId()], $this->ids('/admin/menus?itemsPerPage=1&page=2', $headers));
        $this->assertProblem($this->requestV2('GET', '/admin/menus?position=top', headers: $headers), 422);
    }

    /**
     * La requête SQL renvoyée au super administrateur s'exécute sur la base et rend les mêmes menus, dans le même
     * ordre, que la réponse
     * @return void
     */
    public function testSqlQuery(): void
    {
        $user = $this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]);
        $headers = $this->adminSessionHeaders($user);
        $menu = $this->createNamedMenu($user, "L'été ? 100% \\ a_b");
        $this->createLabelledElement($menu, 'Accueil', 1);
        $this->createNamedMenu($user, "l'été ? 100% \\ a_b bis", [
            'position' => MenuPosition::POSITION_FOOTER->value,
            'type' => MenuType::FOOTER_COLONNES->value,
        ]);
        $this->createNamedMenu(null, 'Autre', ['disabled' => true]);
        $connection = $this->container->get(Connection::class);

        foreach (
            [
                '/admin/menus?sql=true',
                '/admin/menus?sql=true&search=' . rawurlencode("L'ÉTÉ ? 100% \\ A_B") . '&order[name]=desc',
                '/admin/menus?sql=true&status=enabled&author=me&position=footer',
                '/admin/menus?sql=true&order[position]=asc&itemsPerPage=1&page=2',
            ]
            as $path
        ) {
            $response = $this->requestV2('GET', $path, headers: $headers);
            $this->assertEquals(200, $response->getStatusCode(), $path);
            $content = $this->decode($response);
            $this->assertNotSame([], $content['member'], $path);
            $this->assertStringNotContainsString('password', $content['sql'], $path);
            $rows = $connection->executeQuery($content['sql'])->fetchAllAssociative();
            $this->assertSame(
                array_column($content['member'], 'id'),
                array_map(fn(array $row) => $this->firstId($row), $rows),
                $path . "\n" . $content['sql'],
            );
        }
    }

    /**
     * Un nombre par position, menus désactivés exclus ; position inconnue en 404
     * @return void
     */
    public function testDefaultCounts(): void
    {
        $headers = $this->contributorHeaders();
        $this->createNamedMenu(null, 'Haut', ['defaultMenu' => true]);
        $this->createNamedMenu(null, 'Haut bis', ['defaultMenu' => true]);
        $this->createNamedMenu(null, 'Pied', [
            'position' => MenuPosition::POSITION_FOOTER->value,
            'type' => MenuType::FOOTER_COLONNES->value,
            'defaultMenu' => true,
            'disabled' => true,
        ]);

        $response = $this->requestV2('GET', '/admin/menu_default_counts', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminMenuDefaultCount::class);
        $members = $this->decode($response)['member'];
        $this->assertSame(
            ['header' => 2, 'right' => 0, 'footer' => 0, 'left' => 0],
            array_column($members, 'count', 'position'),
        );

        $response = $this->requestV2('GET', '/admin/menu_default_counts/header', headers: $headers);
        $this->assertMatchesResourceItemJsonSchema(AdminMenuDefaultCount::class);
        $this->assertSame(2, $this->decode($response)['count']);
        $this->assertProblem($this->requestV2('GET', '/admin/menu_default_counts/top', headers: $headers), 404);
    }

    /**
     * Valeur de la première colonne id_* d'une ligne, celle du menu dans la requête générée par Doctrine
     * @param array<string, mixed> $row
     * @return int
     */
    private function firstId(array $row): int
    {
        foreach ($row as $column => $value) {
            if (str_starts_with($column, 'id_')) {
                return (int) $value;
            }
        }
        return 0;
    }

    /**
     * Identifiants des menus d'une collection
     * @param string $path
     * @param array $headers
     * @return int[]
     */
    private function ids(string $path, array $headers): array
    {
        $response = $this->requestV2('GET', $path, headers: $headers);
        $this->assertEquals(200, $response->getStatusCode(), $path);
        return array_column($this->decode($response)['member'], 'id');
    }
}
