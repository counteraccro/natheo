<?php

declare(strict_types=1);
/**
 * Tests de l'exécution en lecture seule des requêtes du gestionnaire SQL
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Tests\Service\Api\Admin\Tools\SqlQuery;

use App\Service\Api\Admin\Tools\SqlQuery\SqlReadOnlyExecutor;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class SqlReadOnlyExecutorTest extends KernelTestCase
{
    /**
     * Une écriture que le contrôle aurait laissé passer échoue dans la transaction en lecture seule
     * @return void
     */
    public function testReadOnly(): void
    {
        $this->expectException(Exception::class);
        $this->executor(10)->execute('DELETE FROM sql_manager WHERE id = -1');
    }

    /**
     * Plusieurs instructions envoyées ensemble sont refusées par la connexion
     * @return void
     */
    public function testSingleStatement(): void
    {
        $this->expectException(Exception::class);
        $this->executor(10)->execute('SELECT 1; SELECT 2');
    }

    /**
     * Une requête plus longue que le délai est interrompue par la base
     * @return void
     */
    public function testTimeout(): void
    {
        $connection = static::getContainer()->get(Connection::class);
        $sql =
            $connection->getDatabasePlatform() instanceof PostgreSQLPlatform
                ? 'SELECT pg_sleep(3)'
                : 'SELECT COUNT(*) FROM information_schema.columns a, information_schema.columns b, ' .
                    'information_schema.columns c';
        $started = microtime(true);
        try {
            $this->executor(1)->execute($sql);
            $this->fail('La requête aurait dû être interrompue');
        } catch (Exception) {
            $this->assertLessThan(3, microtime(true) - $started);
        }
    }

    /**
     * @param int $timeout
     * @return SqlReadOnlyExecutor
     */
    private function executor(int $timeout): SqlReadOnlyExecutor
    {
        return new SqlReadOnlyExecutor(static::getContainer()->get(Connection::class), $timeout);
    }
}
