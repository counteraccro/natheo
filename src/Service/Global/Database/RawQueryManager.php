<?php

declare(strict_types=1);
/**
 * Manager qui permet d'executer des RawQuery en fonction du SGBD
 * @author Gourdon Aymeric
 * @version 1.1
 */

namespace App\Service\Global\Database;

use App\Enum\Installation\DoctrineStrategy;
use App\Service\Global\Database\Query\RawMysqlQuery;
use App\Service\Global\Database\Query\RawPostgresQuery;

class RawQueryManager
{
    /**
     * @var mixed|string
     */
    private mixed $rawClass;

    public function __construct()
    {
        $this->rawClass = match (DoctrineStrategy::current()) {
            DoctrineStrategy::MYSQL->value => RawMysqlQuery::class,
            DoctrineStrategy::POSTGRESQL->value => RawPostgresQuery::class,
        };
    }

    /**
     * Vérifie si une table existe dans la base de données
     * Paramètres attendus à l'exécution : table, et schema si $withSchema vaut true
     * @param bool $withSchema
     * @return string
     */
    public function getQueryExistTable(bool $withSchema = true): string
    {
        return $this->rawClass::getQueryExistTable($withSchema);
    }
}
