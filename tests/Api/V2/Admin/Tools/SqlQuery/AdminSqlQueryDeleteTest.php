<?php

declare(strict_types=1);
/**
 * Tests de la suppression d'une requête du gestionnaire SQL
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Tests\Api\V2\Admin\Tools\SqlQuery;

use App\Entity\Admin\Tools\SqlManager;

class AdminSqlQueryDeleteTest extends AdminSqlQueryTestCase
{
    /**
     * Une requête désactivée se supprime ; suppression tracée
     * @return void
     */
    public function testDelete(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->superAdminHeaders($user);
        $sqlQuery = $this->createQuery($user, 'Pages', ['disabled' => true]);
        $id = $sqlQuery->getId();

        $response = $this->requestV2('DELETE', '/admin/sql_queries/' . $id, headers: $headers);
        $this->assertEquals(204, $response->getStatusCode());
        $this->assertNull($this->em->getRepository(SqlManager::class)->find($id));
        $this->assertSame([['delete', (string) $id, 'Pages']], $this->logs());
        $this->assertProblem($this->requestV2('DELETE', '/admin/sql_queries/' . $id, headers: $headers), 404);
    }

    /**
     * Refusée en 403 quand la suppression des données est désactivée, droit annoncé par permissions
     * @return void
     */
    public function testDeletionDisabled(): void
    {
        $this->setAllowDelete(false);
        $headers = $this->superAdminHeaders($user);
        $path = '/admin/sql_queries/' . $this->createQuery($user, 'Pages')->getId();

        $this->assertFalse($this->decode($this->requestV2('GET', $path, headers: $headers))['permissions']['delete']);
        $content = $this->assertProblem($this->requestV2('DELETE', $path, headers: $headers), 403);
        $this->assertSame(
            $this->translator->trans('sql_manager.error.forbidden', domain: 'sql_manager'),
            $content['detail'],
        );
        $this->assertSame(1, $this->em->getRepository(SqlManager::class)->count([]));
    }
}
