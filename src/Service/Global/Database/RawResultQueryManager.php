<?php

declare(strict_types=1);
/**
 * Manager qui permet d'interpréter le résultat des RawQuery en fonction du SGBD
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Service\Global\Database;

use App\Enum\Installation\DoctrineStrategy;
use App\Service\Global\Database\QueryResult\RawResultMysqlQuery;
use App\Service\Global\Database\QueryResult\RawResultPostgresQuery;

class RawResultQueryManager
{
    /**
     * @var mixed|string
     */
    private mixed $rawClass;

    public function __construct()
    {
        $this->rawClass = match (DoctrineStrategy::current()) {
            DoctrineStrategy::MYSQL->value => RawResultMysqlQuery::class,
            DoctrineStrategy::POSTGRESQL->value => RawResultPostgresQuery::class,
        };
    }

    /**
     * Renvoi true si la table existe, false sinon
     * @param array $result
     * @return bool
     */
    public function getResultExistTable(array $result): bool
    {
        return $this->rawClass::getResultExistTable($result);
    }
}
