<?php

declare(strict_types=1);
/**
 * Tests de la modification d'une requête du gestionnaire SQL
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Tests\Api\V2\Admin\Tools\SqlQuery;

use App\Api\V2\Resource\Admin\Tools\SqlQuery\AdminSqlQuery;
use App\Entity\Admin\System\ActionLog;

class AdminSqlQueryPatchTest extends AdminSqlQueryTestCase
{
    /**
     * Nom et requête modifiés, champs tracés sans leurs valeurs ; statut seul tracé disable / enable
     * @return void
     */
    public function testPatch(): void
    {
        $headers = $this->superAdminHeaders($user);
        $sqlQuery = $this->createQuery($user, 'Pages');
        $path = '/admin/sql_queries/' . $sqlQuery->getId();
        $id = (string) $sqlQuery->getId();

        $response = $this->requestV2(
            'PATCH',
            $path,
            body: ['name' => ' Pages publiées ', 'query' => 'SELECT id FROM page'],
            headers: $headers,
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminSqlQuery::class);
        $content = $this->decode($response);
        $this->assertSame(['Pages publiées', 'SELECT id FROM page'], [$content['name'], $content['query']]);
        $log = $this->em->getRepository(ActionLog::class)->findOneBy(['module' => 'sql_manager']);
        $this->assertSame(['name', 'query'], $log?->getChanges());

        $this->assertTrue(
            $this->decode($this->requestV2('PATCH', $path, body: ['disabled' => true], headers: $headers))['disabled'],
        );
        $this->assertFalse(
            $this->decode($this->requestV2('PATCH', $path, body: ['disabled' => false], headers: $headers))['disabled'],
        );
        $this->assertSame(
            [['update', $id, 'Pages publiées'], ['disable', $id, 'Pages publiées'], ['enable', $id, 'Pages publiées']],
            $this->logs(),
        );
    }

    /**
     * Une requête désactivée reste modifiable ; nom vide, requête d'écriture refusés en 422 ; 404 ; 412
     * @return void
     */
    public function testErrors(): void
    {
        $headers = $this->superAdminHeaders($user);
        $path = '/admin/sql_queries/' . $this->createQuery($user, 'Pages', ['disabled' => true])->getId();

        $response = $this->requestV2('PATCH', $path, body: ['query' => 'SELECT 2'], headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());

        foreach ([['name' => '  '], ['query' => 'DELETE FROM page'], ['query' => 'SELECT 1; SELECT 2']] as $body) {
            $content = $this->assertProblem($this->requestV2('PATCH', $path, body: $body, headers: $headers), 422);
            $this->assertSame(array_key_first($body), $content['violations'][0]['propertyPath']);
        }
        $this->assertProblem($this->requestV2('PATCH', '/admin/sql_queries/999999', body: [], headers: $headers), 404);

        $etag = $this->requestV2('GET', $path, headers: $headers)->headers->get('ETag');
        $this->requestV2('PATCH', $path, body: ['name' => 'Autre'], headers: $headers);
        $this->assertProblem(
            $this->requestV2(
                'PATCH',
                $path,
                body: ['name' => 'Encore'],
                headers: ['HTTP_IF_MATCH' => $etag, ...$headers],
            ),
            412,
        );
    }
}
