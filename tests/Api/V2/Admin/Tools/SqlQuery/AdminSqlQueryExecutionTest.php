<?php

declare(strict_types=1);
/**
 * Tests de l'exécution d'une requête du gestionnaire SQL
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Tests\Api\V2\Admin\Tools\SqlQuery;

use App\Api\V2\Resource\Admin\Tools\SqlQuery\AdminSqlQueryExecution;
use App\Entity\Admin\System\ActionLog;

class AdminSqlQueryExecutionTest extends AdminSqlQueryTestCase
{
    /**
     * Colonnes dans l'ordre, valeurs en texte ou null, rien de journalisé
     * @return void
     */
    public function testExecute(): void
    {
        $response = $this->requestV2(
            'POST',
            '/admin/sql_query_executions',
            body: ['query' => "SELECT 1 AS un, 'a;b' AS texte, NULL AS vide;"],
            headers: $this->superAdminHeaders(),
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminSqlQueryExecution::class);
        $content = $this->decode($response);
        $this->assertSame(['un', 'texte', 'vide'], $content['columns']);
        $this->assertSame([['1', 'a;b', null]], $content['rows']);
        $this->assertSame([1, false], [$content['rowCount'], $content['truncated']]);
        $this->assertIsInt($content['duration']);
        $this->assertSame(0, $this->em->getRepository(ActionLog::class)->count([]));
    }

    /**
     * Au-delà de 500 lignes, les 500 premières sont renvoyées
     * @return void
     */
    public function testTruncated(): void
    {
        $content = $this->decode(
            $this->requestV2(
                'POST',
                '/admin/sql_query_executions',
                body: [
                    'query' =>
                        'WITH RECURSIVE s(n) AS (SELECT 1 UNION ALL SELECT n + 1 FROM s WHERE n < 600) SELECT n FROM s',
                ],
                headers: $this->superAdminHeaders(),
            ),
        );
        $this->assertSame([500, true], [$content['rowCount'], $content['truncated']]);
        $this->assertSame(['500'], $content['rows'][499]);
    }

    /**
     * Requête refusée ou erreur de la base : 422 sur query ; module réservé au super administrateur
     * @return void
     */
    public function testErrors(): void
    {
        $headers = $this->superAdminHeaders();
        foreach (
            [
                '',
                'DELETE FROM sql_manager',
                'SELECT 1; SELECT 2',
                'EXPLAIN ANALYZE SELECT 1',
                'SELECT colonne_inconnue FROM sql_manager',
            ]
            as $query
        ) {
            $content = $this->assertProblem(
                $this->requestV2('POST', '/admin/sql_query_executions', body: ['query' => $query], headers: $headers),
                422,
            );
            $this->assertSame('query', $content['violations'][0]['propertyPath'], $query);
        }
        $this->assertStringContainsString('colonne_inconnue', $content['violations'][0]['message']);

        $admin = $this->adminSessionHeaders($this->createUserAdmin(['disabled' => false, 'anonymous' => false]));
        $this->assertProblem(
            $this->requestV2('POST', '/admin/sql_query_executions', body: ['query' => 'SELECT 1'], headers: $admin),
            403,
        );
    }
}
