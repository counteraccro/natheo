<?php

declare(strict_types=1);
/**
 * Schéma réel de la base connectée (tables, nombre de lignes, taille, colonnes) et fichiers de sauvegarde
 * @author Gourdon Aymeric
 * @version 1.1
 */

namespace App\Service\Api\Admin\Tools\Database;

use App\Enum\Admin\Tools\DatabaseManager\DatabaseColumnKey;
use App\Enum\Admin\Tools\DatabaseManager\DatabaseManagerData;
use App\Service\Api\AppApiService;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Filesystem\Exception\IOExceptionInterface;
use Symfony\Component\Filesystem\Filesystem;

class ApiAdminDatabaseService extends AppApiService
{
    /**
     * Au-delà de cette estimation, le nombre de lignes reste l'estimation de la base au lieu d'un COUNT(*)
     * @var int
     */
    public const int EXACT_COUNT_LIMIT = 100_000;

    /**
     * Tables de la base (MySQL) avec leur taille en octets et leur nombre de lignes estimé
     * @var string
     */
    private const string MYSQL_TABLES = 'SELECT table_name AS name, data_length + index_length AS size,
            table_rows AS estimate
        FROM information_schema.tables
        WHERE table_schema = DATABASE() AND table_type = \'BASE TABLE\'
        ORDER BY table_name';

    /**
     * Tables du schéma courant (PostgreSQL) avec leur taille en octets, index et TOAST compris, et leur nombre de
     * lignes estimé (-1 avant la première analyse)
     * @var string
     */
    private const string POSTGRESQL_TABLES = 'SELECT c.relname AS name, pg_total_relation_size(c.oid) AS size,
            c.reltuples::bigint AS estimate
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
     * Tables triées par nom, avec leur taille en octets et leur nombre de lignes : exact jusqu'à EXACT_COUNT_LIMIT,
     * estimé au-delà pour ne pas parcourir une grosse table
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
                'rowCount' =>
                    (int) $row['estimate'] > self::EXACT_COUNT_LIMIT
                        ? (int) $row['estimate']
                        : (int) $connection->fetchOne(
                            'SELECT COUNT(*) FROM ' . $connection->quoteSingleIdentifier((string) $row['name']),
                        ),
                'size' => (int) $row['size'],
            ],
            $rows,
        );
    }

    /**
     * Nombre de tables, lignes et taille en octets de la base, avec les mêmes comptes que getTables()
     * @return array{tableCount: int, rowCount: int, size: int}
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws Exception
     */
    public function getTotals(): array
    {
        $tables = $this->getTables();
        return [
            'tableCount' => count($tables),
            'rowCount' => array_sum(array_column($tables, 'rowCount')),
            'size' => array_sum(array_column($tables, 'size')),
        ];
    }

    /**
     * Noms des tables triés, sans compter leurs lignes
     * @return string[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws Exception
     */
    public function getTableNames(): array
    {
        return array_map(
            'strval',
            $this->getConnection()->fetchFirstColumn(
                $this->isPostgreSql() ? self::POSTGRESQL_TABLES : self::MYSQL_TABLES,
            ),
        );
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
                'key' => DatabaseColumnKey::tryFrom((string) $row['column_key'])?->getSlug(),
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

    /**
     * Sauvegardes du dossier des dumps, la plus récente d'abord
     * @return array<int, array{name: string, size: int, createdAt: \DateTimeImmutable}>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getBackups(): array
    {
        $directory = $this->getBackupDirectory();
        if ($directory === null) {
            return [];
        }
        $backups = [];
        foreach (scandir($directory) ?: [] as $name) {
            $backup = $this->findBackup($name);
            if ($backup !== null) {
                $backups[] = $backup;
            }
        }
        usort($backups, fn(array $a, array $b) => [$b['createdAt'], $a['name']] <=> [$a['createdAt'], $b['name']]);
        return $backups;
    }

    /**
     * Sauvegarde par son nom de fichier, null si le nom est invalide ou le fichier absent
     * @param string $name
     * @return array{name: string, size: int, createdAt: \DateTimeImmutable}|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findBackup(string $name): ?array
    {
        $directory = $this->getBackupDirectory();
        if ($directory === null || !DatabaseManagerData::isValidFileName($name)) {
            return null;
        }
        $path = $directory . DIRECTORY_SEPARATOR . $name;
        if (!is_file($path)) {
            return null;
        }
        return [
            'name' => $name,
            'size' => (int) filesize($path),
            'createdAt' => new \DateTimeImmutable('@' . filemtime($path)),
        ];
    }

    /**
     * Chemin absolu d'une sauvegarde trouvée par findBackup()
     * @param string $name
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getBackupPath(string $name): string
    {
        return $this->getBackupDirectory() . DIRECTORY_SEPARATOR . $name;
    }

    /**
     * Supprime une sauvegarde trouvée par findBackup()
     * @param string $name
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws IOExceptionInterface le système de fichiers refuse la suppression
     */
    public function deleteBackup(string $name): void
    {
        (new Filesystem())->remove($this->getBackupPath($name));
    }

    /**
     * Nom de fichier d'une nouvelle sauvegarde : le nom choisi, sinon un nom daté libre
     * @param string|null $name nom sans extension, déjà validé
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getNewBackupFileName(?string $name): string
    {
        $extension = DatabaseManagerData::FILE_DUMP_EXTENSION->value;
        if ($name !== null && $name !== '') {
            return $name . $extension;
        }
        $base = DatabaseManagerData::FILE_NAME_DUMP->value . date('Y-m-d-H-i-s');
        $candidate = $base;
        for ($i = 2; $this->findBackup($candidate . $extension) !== null; $i++) {
            $candidate = $base . '-' . $i;
        }
        return $candidate . $extension;
    }

    /**
     * Dossier des sauvegardes résolu, null s'il n'existe pas encore
     * @return string|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getBackupDirectory(): ?string
    {
        $directory = realpath((string) $this->getParameterBag()->get('app.dump_directory'));
        return $directory === false ? null : $directory;
    }
}
