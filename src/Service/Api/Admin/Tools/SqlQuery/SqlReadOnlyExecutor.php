<?php

declare(strict_types=1);
/**
 * Exécution d'une requête du gestionnaire SQL dans une transaction en lecture seule, toujours annulée
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Service\Api\Admin\Tools\SqlQuery;

use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class SqlReadOnlyExecutor
{
    /**
     * Nombre maximal de lignes renvoyées
     * @var int
     */
    public const int MAX_ROWS = 500;

    /**
     * @param Connection $connection connexion de l'application, dont les paramètres ouvrent la connexion d'exécution
     * @param int $timeout durée maximale d'une requête, en secondes
     */
    public function __construct(
        private readonly Connection $connection,
        #[Autowire(param: 'app.sql_manager.timeout')] private readonly int $timeout,
    ) {}

    /**
     * Exécute une requête déjà contrôlée par SqlStatementChecker. La requête passe par une connexion à part, sans
     * les middlewares de l'application : sa transaction et ses limites ne touchent pas l'ORM
     * @param string $sql
     * @return array{columns: string[], rows: array<int, array<int, string|null>>, truncated: bool, duration: int}
     * @throws Exception erreur de la base, délai dépassé compris
     */
    public function execute(string $sql): array
    {
        $connection = DriverManager::getConnection($this->params(), new Configuration());
        try {
            $this->start($connection);
            $started = hrtime(true);
            $result = $connection->executeQuery($sql);
            $columns = [];
            for ($i = 0; $i < $result->columnCount(); $i++) {
                $columns[] = $result->getColumnName($i);
            }
            $rows = [];
            $truncated = false;
            while (($row = $result->fetchNumeric()) !== false) {
                if (count($rows) === self::MAX_ROWS) {
                    $truncated = true;
                    break;
                }
                $rows[] = array_map($this->toText(...), $row);
            }
            $result->free();
            $duration = (int) round((hrtime(true) - $started) / 1e6);
        } finally {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            $connection->close();
        }
        return ['columns' => $columns, 'rows' => $rows, 'truncated' => $truncated, 'duration' => $duration];
    }

    /**
     * Paramètres de la connexion de l'application, une seule instruction par envoi avec pdo_mysql
     * @return array<string, mixed>
     */
    private function params(): array
    {
        $params = $this->connection->getParams();
        if (($params['driver'] ?? null) === 'pdo_mysql') {
            $params['driverOptions'] = [\Pdo\Mysql::ATTR_MULTI_STATEMENTS => false] + ($params['driverOptions'] ?? []);
        }
        return $params;
    }

    /**
     * Ouvre la transaction en lecture seule et borne la durée de la requête
     * @param Connection $connection
     * @return void
     * @throws Exception
     */
    private function start(Connection $connection): void
    {
        $platform = $connection->getDatabasePlatform();
        if ($platform instanceof PostgreSQLPlatform) {
            $connection->beginTransaction();
            $connection->executeStatement('SET TRANSACTION READ ONLY');
            $connection->executeStatement('SET LOCAL statement_timeout = ' . $this->timeout * 1000);
            return;
        }
        // MariaDB compte en secondes et borne toute instruction, MySQL compte en millisecondes et borne les SELECT
        $connection->executeStatement(
            $platform instanceof MariaDBPlatform
                ? 'SET SESSION max_statement_time = ' . $this->timeout
                : 'SET SESSION max_execution_time = ' . $this->timeout * 1000,
        );
        $connection->executeStatement('SET TRANSACTION READ ONLY');
        $connection->beginTransaction();
    }

    /**
     * Valeur d'une cellule en texte : booléen en true / false, binaire illisible en hexadécimal
     * @param mixed $value
     * @return string|null
     */
    private function toText(mixed $value): ?string
    {
        if (is_resource($value)) {
            $value = (string) stream_get_contents($value);
        }
        return match (true) {
            $value === null => null,
            is_bool($value) => $value ? 'true' : 'false',
            is_string($value) && !mb_check_encoding($value, 'UTF-8') => '0x' . bin2hex($value),
            default => (string) $value,
        };
    }
}
