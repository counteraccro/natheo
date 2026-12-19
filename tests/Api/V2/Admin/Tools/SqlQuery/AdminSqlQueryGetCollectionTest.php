<?php

declare(strict_types=1);
/**
 * Tests de la collection des requêtes du gestionnaire SQL
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Tests\Api\V2\Admin\Tools\SqlQuery;

use App\Api\V2\Resource\Admin\Tools\SqlQuery\AdminSqlQuery;
use Doctrine\DBAL\Connection;

class AdminSqlQueryGetCollectionTest extends AdminSqlQueryTestCase
{
    /**
     * Recherche dans le nom et la requête, statut, auteur, tri ; l'auteur supprimé donne null
     * @return void
     */
    public function testCollection(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->superAdminHeaders($user);
        $first = $this->createQuery($user, 'Pages publiées', ['query' => 'SELECT id FROM page']);
        $second = $this->createQuery(null, 'Comptes', ['query' => 'SELECT login FROM user', 'disabled' => true]);

        $response = $this->requestV2('GET', '/admin/sql_queries?order[name]=asc', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminSqlQuery::class);
        $content = $this->decode($response);
        $this->assertSame(['Comptes', 'Pages publiées'], array_column($content['member'], 'name'));
        $this->assertTrue($content['member'][0]['permissions']['delete']);
        $this->assertSame($user->getLogin(), $content['member'][1]['author']['login']);

        $this->assertSame([$second->getId()], $this->ids('/admin/sql_queries?search=LOGIN', $headers));
        $this->assertSame([$first->getId()], $this->ids('/admin/sql_queries?search=publi', $headers));
        $this->assertSame([$second->getId()], $this->ids('/admin/sql_queries?status=disabled', $headers));
        $this->assertSame([$first->getId()], $this->ids('/admin/sql_queries?author=me', $headers));
    }

    /**
     * La requête de sql=true, exécutée telle quelle, rend les mêmes lignes
     * @return void
     */
    public function testSqlQuery(): void
    {
        $headers = $this->superAdminHeaders($user);
        $this->createQuery($user, "L'été ? 100% \\ a_b");
        $this->createQuery(null, 'Autre', ['disabled' => true]);
        $connection = $this->container->get(Connection::class);

        foreach (
            [
                '/admin/sql_queries?sql=true',
                '/admin/sql_queries?sql=true&search=' . rawurlencode("L'ÉTÉ ? 100% \\ A_B") . '&order[name]=desc',
                '/admin/sql_queries?sql=true&status=disabled&order[updatedAt]=asc',
            ]
            as $path
        ) {
            $content = $this->decode($this->requestV2('GET', $path, headers: $headers));
            $this->assertNotSame([], $content['member'], $path);
            $this->assertStringNotContainsString('password', $content['sql'], $path);
            $rows = $connection->executeQuery($content['sql'])->fetchAllNumeric();
            $this->assertSame(
                array_column($content['member'], 'id'),
                array_map(fn(array $row) => (int) $row[0], $rows),
            );
        }
    }

    /**
     * Le module est réservé au super administrateur
     * @return void
     */
    public function testRights(): void
    {
        $admin = $this->adminSessionHeaders($this->createUserAdmin(['disabled' => false, 'anonymous' => false]));
        $this->assertProblem($this->requestV2('GET', '/admin/sql_queries', headers: $admin), 403);
    }

    /**
     * @param string $path
     * @param array<string, string> $headers
     * @return int[]
     */
    private function ids(string $path, array $headers): array
    {
        return array_column($this->decode($this->requestV2('GET', $path, headers: $headers))['member'], 'id');
    }
}
