<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de l'enum DatabasePlatform des systèmes de base de données
 */

namespace App\Tests\Enum\Admin\System\Information;

use App\Enum\Admin\System\Information\DatabasePlatform;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\MariaDB1060Platform;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\DBAL\Platforms\MySQL84Platform;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQL120Platform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DatabasePlatformTest extends TestCase
{
    /**
     * Plateformes DBAL et système attendu, versions dérivées comprises
     * @return array<string, array{AbstractPlatform, DatabasePlatform}>
     */
    public static function platforms(): array
    {
        return [
            'mysql' => [new MySQLPlatform(), DatabasePlatform::MYSQL],
            'mysql 8.4' => [new MySQL84Platform(), DatabasePlatform::MYSQL],
            'mariadb' => [new MariaDBPlatform(), DatabasePlatform::MARIADB],
            'mariadb 10.6' => [new MariaDB1060Platform(), DatabasePlatform::MARIADB],
            'postgresql' => [new PostgreSQLPlatform(), DatabasePlatform::POSTGRESQL],
            'postgresql 12' => [new PostgreSQL120Platform(), DatabasePlatform::POSTGRESQL],
        ];
    }

    /**
     * MariaDB, qui hérite de MySQL dans DBAL, est reconnue comme telle
     * @param AbstractPlatform $platform
     * @param DatabasePlatform $expected
     * @return void
     */
    #[DataProvider('platforms')]
    public function testFromPlatform(AbstractPlatform $platform, DatabasePlatform $expected): void
    {
        $this->assertSame($expected, DatabasePlatform::fromPlatform($platform));
    }
}
