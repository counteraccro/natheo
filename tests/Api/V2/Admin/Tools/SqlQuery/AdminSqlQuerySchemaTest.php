<?php

declare(strict_types=1);
/**
 * Tests du schéma de la base servi à l'éditeur du gestionnaire SQL
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Tests\Api\V2\Admin\Tools\SqlQuery;

use App\Api\V2\Resource\Admin\Tools\SqlQuery\AdminSqlQuerySchema;

class AdminSqlQuerySchemaTest extends AdminSqlQueryTestCase
{
    /**
     * Tables triées par nom, colonnes avec leur type
     * @return void
     */
    public function testSchema(): void
    {
        $response = $this->requestV2('GET', '/admin/sql_query_schema', headers: $this->superAdminHeaders());
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminSqlQuerySchema::class);
        $content = $this->decode($response);

        $names = array_column($content['tables'], 'name');
        $sorted = $names;
        sort($sorted);
        $this->assertSame($sorted, $names);
        $table = $content['tables'][array_search('sql_manager', $names, true)];
        $columns = array_column($table['columns'], 'type', 'name');
        $this->assertEqualsCanonicalizing(
            ['id', 'user_id', 'name', 'query', 'disabled', 'created_at', 'updated_at'],
            array_keys($columns),
        );
        $this->assertSame('id', $table['columns'][0]['name']);
        $this->assertStringContainsString('255', $columns['name']);
        $this->assertContains($content['platform'], ['mysql', 'postgresql']);
    }

    /**
     * Le module est réservé au super administrateur
     * @return void
     */
    public function testRights(): void
    {
        $admin = $this->adminSessionHeaders($this->createUserAdmin(['disabled' => false, 'anonymous' => false]));
        $this->assertProblem($this->requestV2('GET', '/admin/sql_query_schema', headers: $admin), 403);
    }
}
