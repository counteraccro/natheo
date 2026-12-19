<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Connexions ouvertes avec les accès saisis à l'installation : état de la base, version du serveur, création
 */

namespace App\Service\Api\Installation;

use App\Api\V2\Input\Installation\InstallationDatabaseInput;
use App\Enum\Installation\DatabaseServer;
use App\Enum\Installation\DatabaseStatus;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception;
use Psr\Log\LoggerInterface;

readonly class DatabaseInspector
{
    /**
     * Secondes laissées au serveur pour répondre
     * @var int
     */
    private const int TIMEOUT = 5;

    /**
     * Base présente sur tout serveur PostgreSQL, utilisée quand celle du site n'existe pas encore
     * @var string
     */
    private const string POSTGRESQL_DEFAULT_DATABASE = 'postgres';

    /**
     * Tables et vues de tous les rôles, information_schema ne montrant que celles accessibles à l'utilisateur
     * @var string
     */
    private const string POSTGRESQL_COUNT = <<<'SQL'
    SELECT COUNT(*)
    FROM pg_catalog.pg_class c
    INNER JOIN pg_catalog.pg_namespace n ON n.oid = c.relnamespace
    WHERE c.relkind IN ('r', 'p', 'v', 'm', 'f')
      AND n.nspname <> 'information_schema'
      AND n.nspname NOT LIKE 'pg\_%'
    SQL;

    public function __construct(private LoggerInterface $logger) {}

    /**
     * Se connecte à la base, ou au serveur si elle n'existe pas, et compte ses tables
     * @param InstallationDatabaseInput $database
     * @return DatabaseInspection
     */
    public function inspect(InstallationDatabaseInput $database): DatabaseInspection
    {
        $server = $this->getServer($database);
        $connection = $this->connect($database, $database->name);
        try {
            $count = (int) $connection->fetchOne(
                $server === DatabaseServer::POSTGRESQL
                    ? self::POSTGRESQL_COUNT
                    : 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()',
            );
            return $this->describe(
                $connection,
                $server,
                $count === 0 ? DatabaseStatus::EMPTY : DatabaseStatus::NOT_EMPTY,
            );
        } catch (Exception $exception) {
            $status = $this->getFailure($exception);
            if ($status === null) {
                return $this->inspectServer($database, $server);
            }
            return new DatabaseInspection($status);
        } finally {
            $connection->close();
        }
    }

    /**
     * Crée la base
     * @param InstallationDatabaseInput $database
     * @return void
     * @throws Exception si l'utilisateur n'a pas le droit de créer une base
     */
    public function create(InstallationDatabaseInput $database): void
    {
        $server = $this->getServer($database);
        $connection = $this->connect($database, $this->getDefaultDatabase($server));
        try {
            $name = $connection->quoteSingleIdentifier($database->name);
            $connection->executeStatement(
                $server === DatabaseServer::POSTGRESQL
                    ? 'CREATE DATABASE ' . $name
                    : 'CREATE DATABASE ' . $name . ' CHARACTER SET ' . $server->charset(),
            );
        } finally {
            $connection->close();
        }
    }

    /**
     * Valeur de DATABASE_URL pour ces accès
     * @param InstallationDatabaseInput $database
     * @param string $serverVersion
     * @return string
     */
    public function buildUrl(InstallationDatabaseInput $database, string $serverVersion): string
    {
        $server = $this->getServer($database);
        return sprintf(
            '%s://%s:%s@%s:%d/%s?serverVersion=%s&charset=%s',
            $server->getSlug(),
            rawurlencode($database->user),
            rawurlencode($database->password),
            $database->host,
            $database->port,
            $database->name,
            rawurlencode($serverVersion),
            $server->charset(),
        );
    }

    /**
     * Serveur joignable dont la base n'existe pas
     * @param InstallationDatabaseInput $database
     * @param DatabaseServer $server
     * @return DatabaseInspection
     */
    private function inspectServer(InstallationDatabaseInput $database, DatabaseServer $server): DatabaseInspection
    {
        $connection = $this->connect($database, $this->getDefaultDatabase($server));
        try {
            return $this->describe($connection, $server, DatabaseStatus::TO_CREATE);
        } catch (Exception $exception) {
            $status = $this->getFailure($exception);
            if ($status === null) {
                $this->logger->error('Connexion à la base pendant l\'installation : ' . $exception->getMessage());
            }
            return new DatabaseInspection($status ?? DatabaseStatus::ERROR);
        } finally {
            $connection->close();
        }
    }

    /**
     * Ajoute à l'état le nom et la version du serveur, réduits à leurs nombres
     * @param Connection $connection
     * @param DatabaseServer $server
     * @param DatabaseStatus $status
     * @return DatabaseInspection
     * @throws Exception
     */
    private function describe(
        Connection $connection,
        DatabaseServer $server,
        DatabaseStatus $status,
    ): DatabaseInspection {
        $version = $connection->getServerVersion();
        if (preg_match('/(\d+(?:\.\d+)+)-MariaDB/i', $version, $matches) === 1) {
            return new DatabaseInspection($status, 'MariaDB ' . $matches[1], $matches[1] . '-MariaDB');
        }
        preg_match('/\d+(?:\.\d+)*/', $version, $matches);
        $number = $matches[0] ?? $version;
        $name = $server === DatabaseServer::POSTGRESQL ? 'PostgreSQL ' : 'MySQL ';
        return new DatabaseInspection($status, $name . $number, $number);
    }

    /**
     * @param InstallationDatabaseInput $database
     * @param string|null $name base ouverte, aucune si null
     * @return Connection
     */
    private function connect(InstallationDatabaseInput $database, ?string $name): Connection
    {
        $server = $this->getServer($database);
        $params = [
            'driver' => $server->driver(),
            'host' => $database->host,
            'port' => $database->port,
            'user' => $database->user,
            'password' => $database->password,
            'charset' => $server->charset(),
            'driverOptions' => [\PDO::ATTR_TIMEOUT => self::TIMEOUT],
        ];
        return DriverManager::getConnection($name === null ? $params : [...$params, 'dbname' => $name]);
    }

    /**
     * @param InstallationDatabaseInput $database
     * @return DatabaseServer
     */
    private function getServer(InstallationDatabaseInput $database): DatabaseServer
    {
        return DatabaseServer::tryFromSlug($database->server) ??
            throw new \InvalidArgumentException(sprintf('Serveur « %s » inconnu', $database->server));
    }

    /**
     * @param DatabaseServer $server
     * @return string|null
     */
    private function getDefaultDatabase(DatabaseServer $server): ?string
    {
        return $server === DatabaseServer::POSTGRESQL ? self::POSTGRESQL_DEFAULT_DATABASE : null;
    }

    /**
     * Cause d'un refus de connexion. PostgreSQL ne donne que le texte de l'erreur, dans la langue du serveur
     * @param Exception $exception
     * @return DatabaseStatus|null null pour une base absente ou une cause inconnue
     */
    private function getFailure(Exception $exception): ?DatabaseStatus
    {
        $code = $exception->getCode();
        $message = $exception->getMessage();
        return match (true) {
            in_array($code, [1045, 1698], true),
            preg_match('/authentication failed|role "[^"]*" does not exist|no password supplied/', $message) === 1
                => DatabaseStatus::CREDENTIALS_REFUSED,
            $code === 1044, str_contains($message, 'permission denied for database') => DatabaseStatus::FORBIDDEN,
            in_array($code, [2002, 2003, 2005, 2006], true),
            preg_match('/could not translate host|Connection refused|timeout expired|No route to host/i', $message) ===
                1
                => DatabaseStatus::UNREACHABLE,
            default => null,
        };
    }
}
