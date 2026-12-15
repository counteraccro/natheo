<?php

declare(strict_types=1);
/**
 * Lecture du schéma réel de la base connectée : tables, nombre de lignes, taille et colonnes
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Service\Api\Admin\Tools\Database;

use App\Service\Api\AppApiService;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiAdminDatabaseService extends AppApiService
{
    /**
     * Tables de la base (MySQL) avec leur taille en octets
     * @var string
     */
    private const string MYSQL_TABLES = 'SELECT table_name AS name, data_length + index_length AS size
        FROM information_schema.tables
        WHERE table_schema = DATABASE() AND table_type = \'BASE TABLE\'
        ORDER BY table_name';

    /**
     * Tables du schéma courant (PostgreSQL) avec leur taille en octets, index et TOAST compris
     * @var string
     */
    private const string POSTGRESQL_TABLES = 'SELECT c.relname AS name, pg_total_relation_size(c.oid) AS size
        FROM pg_class c
        JOIN pg_namespace n ON n.oid = c.relnamespace
        WHERE n.nspname = current_schema() AND c.relkind IN (\'r\', \'p\')
        ORDER BY c.relname';

    /**
     * Colonnes (MySQL) ; column_key vaut PRI, UNI, MUL ou une chaîne vide
     * @var string
     */
    private const string MYSQL_COLUMNS = 'SELECT table_name AS table_name, column_name AS name, column_type AS type,
            is_nullable AS nullable, column_default AS default_value, column_key AS column_key
        FROM information_schema.columns
        WHERE table_schema = DATABASE() %s
        ORDER BY table_name, ordinal_position';

    /**
     * Colonnes (PostgreSQL) ; la clé vient des index de la table qui contiennent la colonne
     * @var string
     */
    private const string POSTGRESQL_COLUMNS = 'SELECT c.table_name AS table_name, c.column_name AS name,
            CASE WHEN c.character_maximum_length IS NULL THEN c.data_type
                ELSE c.data_type || \'(\' || c.character_maximum_length || \')\' END AS type,
            c.is_nullable AS nullable, c.column_default AS default_value,
            (SELECT CASE WHEN COUNT(*) = 0 THEN NULL WHEN bool_or(i.indisprimary) THEN \'PRI\'
                    WHEN bool_or(i.indisunique) THEN \'UNI\' ELSE \'MUL\' END
                FROM pg_index i
                JOIN pg_class t ON t.oid = i.indrelid
                JOIN pg_namespace n ON n.oid = t.relnamespace
                JOIN pg_attribute a ON a.attrelid = t.oid AND a.attnum = ANY(i.indkey)
                WHERE n.nspname = c.table_schema AND t.relname = c.table_name
                    AND a.attname = c.column_name) AS column_key
        FROM information_schema.columns c
        WHERE c.table_schema = current_schema() %s
        ORDER BY c.table_name, c.ordinal_position';

    /**
     * Clé d'une colonne, depuis le column_key de MySQL
     * @var array<string, string>
     */
    private const array KEYS = ['PRI' => 'primary', 'UNI' => 'unique', 'MUL' => 'index'];

    /**
     * Tables triées par nom, avec leur nombre exact de lignes et leur taille en octets
     * @return array<int, array{name: string, rowCount: int, size: int}>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws Exception
     */
    public function getTables(): array
    {
        $connection = $this->getConnection();
        $rows = $connection->fetchAllAssociative($this->isPostgreSql() ? self::POSTGRESQL_TABLES : self::MYSQL_TABLES);
        return array_map(
            fn(array $row) => [
                'name' => (string) $row['name'],
                'rowCount' => (int) $connection->fetchOne(
                    'SELECT COUNT(*) FROM ' . $connection->quoteSingleIdentifier((string) $row['name']),
                ),
                'size' => (int) $row['size'],
            ],
            $rows,
        );
    }

    /**
     * Vrai si la table existe dans la base connectée
     * @param string $name
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws Exception
     */
    public function hasTable(string $name): bool
    {
        return in_array($name, array_column($this->getTables(), 'name'), true);
    }

    /**
     * Colonnes de chaque table dans leur ordre, ou d'une seule table
     * @param string|null $table
     * @return array<string, array<int, array{name: string, type: string, nullable: bool, default: ?string,
     *     key: ?string}>> colonnes indexées par nom de table
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws Exception
     */
    public function getColumns(?string $table = null): array
    {
        $postgresql = $this->isPostgreSql();
        $sql = sprintf(
            $postgresql ? self::POSTGRESQL_COLUMNS : self::MYSQL_COLUMNS,
            $table === null ? '' : 'AND ' . ($postgresql ? 'c.' : '') . 'table_name = :table',
        );
        $rows = $this->getConnection()->fetchAllAssociative($sql, $table === null ? [] : ['table' => $table]);

        $columns = [];
        foreach ($rows as $row) {
            $columns[(string) $row['table_name']][] = [
                'name' => (string) $row['name'],
                'type' => (string) $row['type'],
                'nullable' => $row['nullable'] === 'YES',
                'default' => $row['default_value'] === null ? null : (string) $row['default_value'],
                'key' => self::KEYS[(string) $row['column_key']] ?? null,
            ];
        }
        return $columns;
    }

    /**
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws Exception
     */
    public function isPostgreSql(): bool
    {
        return $this->getConnection()->getDatabasePlatform() instanceof PostgreSQLPlatform;
    }

    /**
     * @return Connection
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getConnection(): Connection
    {
        return $this->getEntityManager()->getConnection();
    }
}
