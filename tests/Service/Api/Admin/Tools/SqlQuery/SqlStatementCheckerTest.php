<?php

declare(strict_types=1);
/**
 * Tests du contrôle des requêtes du gestionnaire SQL
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Tests\Service\Api\Admin\Tools\SqlQuery;

use App\Service\Api\Admin\Tools\SqlQuery\SqlStatementChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SqlStatementCheckerTest extends TestCase
{
    /**
     * Requêtes acceptées sur les deux plateformes
     * @return array<string, array{0: string}>
     */
    public static function acceptedProvider(): array
    {
        return [
            'select' => ['SELECT 1'],
            'point-virgule final' => ["select 1;\n"],
            'with' => ['WITH a AS (SELECT 1 AS n) SELECT n FROM a'],
            'parenthèses' => ['(SELECT 1) UNION (SELECT 2)'],
            'point-virgule dans une chaîne' => ["SELECT ';' AS a"],
            'mot refusé dans une chaîne' => ["SELECT id FROM page WHERE titre = 'delete; drop'"],
            'commentaire de ligne' => ["SELECT 1 -- ; DELETE FROM page\n"],
            'commentaire de bloc' => ['SELECT /* ; INTO OUTFILE */ 1'],
            'explain' => ['EXPLAIN SELECT * FROM page'],
            'show' => ['SHOW TABLES'],
            'describe' => ['DESCRIBE page'],
            'guillemet doublé' => ["SELECT 'l''été; drop'"],
        ];
    }

    /**
     * @param string $sql
     * @return void
     */
    #[DataProvider('acceptedProvider')]
    public function testAccepted(string $sql): void
    {
        $this->assertNull(SqlStatementChecker::analyse($sql, false), 'MySQL : ' . $sql);
        $this->assertNull(SqlStatementChecker::analyse($sql, true), 'PostgreSQL : ' . $sql);
    }

    /**
     * Requêtes refusées sur les deux plateformes, avec la clé du motif
     * @return array<string, array{0: string, 1: string}>
     */
    public static function refusedProvider(): array
    {
        return [
            'delete' => ['DELETE FROM page', 'statement'],
            'insert' => ['insert into tag (color) values (1)', 'statement'],
            'set' => ['SET autocommit = 1', 'statement'],
            'plusieurs instructions' => ['SELECT 1; DELETE FROM page', 'multiple_statements'],
            'commit puis écriture' => ['SELECT 1; COMMIT; DELETE FROM page', 'multiple_statements'],
            'explain analyze' => ['EXPLAIN ANALYZE SELECT 1', 'explain_analyze'],
            'explain (analyze)' => ['EXPLAIN (ANALYZE, BUFFERS) SELECT 1', 'explain_analyze'],
        ];
    }

    /**
     * @param string $sql
     * @param string $key
     * @return void
     */
    #[DataProvider('refusedProvider')]
    public function testRefused(string $sql, string $key): void
    {
        foreach ([false, true] as $postgresql) {
            $this->assertSame(
                'sql_manager.validation.' . $key,
                SqlStatementChecker::analyse($sql, $postgresql)?->getMessage(),
                ($postgresql ? 'PostgreSQL : ' : 'MySQL : ') . $sql,
            );
        }
    }

    /**
     * Règles propres à MySQL : fichiers, commentaires « -- » et « # », commentaires exécutables, barre oblique
     * inverse dans une chaîne lue avec et sans NO_BACKSLASH_ESCAPES
     * @return void
     */
    public function testMysql(): void
    {
        $this->assertSame('forbidden', $this->key("SELECT login FROM user INTO OUTFILE '/tmp/a.csv'", false));
        $this->assertSame('forbidden', $this->key("SELECT 1 INTO  DUMPFILE '/tmp/a'", false));
        $this->assertSame('forbidden', $this->key("SELECT LOAD_FILE('/etc/passwd')", false));
        $this->assertSame('multiple_statements', $this->key('SELECT 1--1;DELETE FROM page', false));
        $this->assertNull($this->key("SELECT 1 # ; DELETE FROM page\n", false));
        $this->assertSame('executable_comment', $this->key('SELECT 1 /*!50000 ; DELETE FROM page */', false));
        $this->assertSame('executable_comment', $this->key('SELECT 1 /*M! ; COMMIT; DELETE FROM page */', false));
        $this->assertSame('executable_comment', $this->key('SELECT 1 /*m!100000 ; DELETE FROM page */', false));
        $this->assertSame('forbidden', $this->key("SELECT `LOAD_FILE`('/etc/passwd')", false));
        $this->assertSame('multiple_statements', $this->key("SELECT 'a\\'; DELETE FROM page; --'", false));
        $this->assertNull($this->key("SELECT 'C:\\dossier ; fichier'", false));
        $this->assertNull($this->key("SELECT 'l''été ; ok'", false));
        $this->assertNull($this->key('SELECT `a;b` FROM page', false));
    }

    /**
     * Règles propres à PostgreSQL : fonctions d'administration, chaînes dollar, barre oblique inverse littérale
     * @return void
     */
    public function testPostgresql(): void
    {
        $this->assertSame('forbidden', $this->key("SELECT pg_read_file('/etc/passwd')", true));
        $this->assertSame('forbidden', $this->key("SELECT set_config('search_path', 'x', false)", true));
        $this->assertSame('forbidden', $this->key("SELECT dblink_exec('x', 'DELETE FROM page')", true));
        $this->assertSame('forbidden', $this->key('SELECT PG_TERMINATE_BACKEND (12)', true));
        $this->assertNull($this->key("SELECT pg_read_file FROM page WHERE a = 'pg_read_file(x)'", true));
        $this->assertNull($this->key('SELECT $$;$$, $t$ ; DELETE $t$', true));
        $this->assertSame('multiple_statements', $this->key("SELECT 'a\\'; DELETE FROM page; --'", true));
        $this->assertNull($this->key("SELECT E'a\\'; DELETE'", true));
        $this->assertNull($this->key('SELECT 5 # 3', true));
        $this->assertNull($this->key('SELECT "a;b" FROM page', true));
        $this->assertSame('forbidden', $this->key('SELECT "pg_terminate_backend"(1)', true));
        $this->assertSame('forbidden', $this->key('SELECT pg_catalog."pg_read_file"(\'/etc/passwd\')', true));
        $this->assertSame('forbidden', $this->key('SELECT "set_config"(\'a\', \'b\', false)', true));
        $this->assertSame('forbidden', $this->key("SELECT pg_stat_file('/etc/passwd')", true));
        $this->assertSame('forbidden', $this->key("SELECT pg_ls_logdir()", true));
        $this->assertSame(
            'multiple_statements',
            $this->key('SELECT 1 AS a$x$ ; COMMIT; DELETE FROM page; SELECT 1 AS b$x$', true),
        );
    }

    /**
     * Suffixe de la clé du motif de refus, null si la requête est acceptée
     * @param string $sql
     * @param bool $postgresql
     * @return string|null
     */
    private function key(string $sql, bool $postgresql): ?string
    {
        $message = SqlStatementChecker::analyse($sql, $postgresql)?->getMessage();
        return $message === null ? null : substr($message, strlen('sql_manager.validation.'));
    }
}
