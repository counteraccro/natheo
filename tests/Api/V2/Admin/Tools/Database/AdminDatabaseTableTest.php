<?php

declare(strict_types=1);
/**
 * Tests des tables de la base
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Tests\Api\V2\Admin\Tools\Database;

use App\Api\V2\Resource\Admin\Tools\Database\AdminDatabaseTable;
use App\Tests\Api\V2\AppApiV2TestCase;

class AdminDatabaseTableTest extends AppApiV2TestCase
{
    /**
     * Tables triées par nom avec leur nombre exact de lignes
     * @return void
     */
    public function testCollection(): void
    {
        $user = $this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]);
        $headers = $this->adminSessionHeaders($user);
        $this->createSqlManager($user);
        $this->createSqlManager($user);

        $response = $this->requestV2('GET', '/admin/database_tables', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminDatabaseTable::class);
        $member = $this->decode($response)['member'];
        $names = array_column($member, 'name');
        $sorted = $names;
        sort($sorted);
        $this->assertSame($sorted, $names);
        $this->assertSame(2, $member[array_search('sql_manager', $names, true)]['rowCount']);
    }

    /**
     * Colonnes d'une table avec leur clé ; table inconnue en 404 ; module réservé au super administrateur
     * @return void
     */
    public function testItem(): void
    {
        $headers = $this->adminSessionHeaders($this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]));

        $response = $this->requestV2('GET', '/admin/database_tables/sql_manager', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminDatabaseTable::class);
        $columns = array_column($this->decode($response)['columns'], null, 'name');
        $this->assertSame('primary', $columns['id']['key']);
        $this->assertSame('index', $columns['user_id']['key']);
        $this->assertNull($columns['name']['key']);
        $this->assertFalse($columns['name']['nullable']);
        $this->assertTrue($columns['updated_at']['nullable']);

        $content = $this->assertProblem(
            $this->requestV2('GET', '/admin/database_tables/absente', headers: $headers),
            404,
        );
        $this->assertStringContainsString('absente', $content['detail']);

        $admin = $this->adminSessionHeaders($this->createUserAdmin(['disabled' => false, 'anonymous' => false]));
        $this->assertProblem($this->requestV2('GET', '/admin/database_tables', headers: $admin), 403);
    }
}
