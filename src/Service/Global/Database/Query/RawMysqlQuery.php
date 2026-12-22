<?php

declare(strict_types=1);
/**
 * Class Qui permet d'obtenir des requêtes SQL venant de mysql
 * @author Gourdon Aymeric
 * @version 1.2
 */
namespace App\Service\Global\Database\Query;

class RawMysqlQuery implements RawQueryInterface
{
    /**
     * @inheritDoc
     */
    public static function getQueryExistTable(bool $withSchema = true): string
    {
        $sqlSchema = $withSchema ? 'TABLE_SCHEMA = :schema AND ' : '';

        return 'SELECT TABLE_NAME
                FROM INFORMATION_SCHEMA.TABLES
                WHERE ' .
            $sqlSchema .
            'TABLE_NAME = :table';
    }
}
