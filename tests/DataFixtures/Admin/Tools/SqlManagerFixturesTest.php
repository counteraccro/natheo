<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test des requêtes de démonstration du gestionnaire SQL : acceptées et exécutables sur la plateforme de la base
 */
namespace App\Tests\DataFixtures\Admin\Tools;

use App\DataFixtures\Admin\Tools\SqlManagerFixtures;
use App\Service\Api\Admin\Tools\SqlQuery\SqlReadOnlyExecutor;
use App\Service\Api\Admin\Tools\SqlQuery\SqlStatementChecker;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Yaml\Yaml;

class SqlManagerFixturesTest extends KernelTestCase
{
    /**
     * Requêtes du fichier de données, indexées par leur référence
     * @return array<string, array{string}>
     */
    public static function queries(): array
    {
        $file =
            dirname(__DIR__, 4) .
            DIRECTORY_SEPARATOR .
            'src' .
            DIRECTORY_SEPARATOR .
            'DataFixtures' .
            DIRECTORY_SEPARATOR .
            'data' .
            DIRECTORY_SEPARATOR .
            SqlManagerFixtures::SQL_MANAGER_FIXTURES_DATA_FILE;
        return array_map(fn(array $data): array => [$data['query']], Yaml::parseFile($file)['sql_manager']);
    }

    /**
     * Chaque requête passe le contrôle de lecture seule et s'exécute sans erreur
     * @param string $query
     * @return void
     */
    #[DataProvider('queries')]
    public function testQueryRuns(string $query): void
    {
        $connection = static::getContainer()->get(Connection::class);
        $this->assertNull((new SqlStatementChecker($connection))->check($query));

        $result = (new SqlReadOnlyExecutor($connection, 10))->execute($query);
        $this->assertNotEmpty($result['columns']);
    }
}
