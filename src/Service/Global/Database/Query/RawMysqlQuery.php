<?php

declare(strict_types=1);
/**
 * Class Qui permet d'obtenir des requêtes SQL venant de mysql
 * @author Gourdon Aymeric
 * @version 1.1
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

    /**
     * @inheritDoc
     */
    public static function getQueryAllDatabase(): string
    {
        return 'SHOW DATABASES;';
    }

    /**
     * @inheritDoc
     */
    public static function getQueryCheckConnexion(): string
    {
        return 'SELECT 1;';
    }

    /**
     * @inheritDoc
     */
    public static function getQueryTotalStatByKey(): string
    {
        return 'SELECT SUM(CAST(ps.value AS SIGNED)) AS nb
        FROM page_statistique ps
        JOIN page p ON p.id = ps.page_id
        WHERE ps.key = :key
        AND p.status = :status';
    }

    /**
     * @inheritDoc
     */
    public static function getQueryPageMostViewedByKey(int $limit): string
    {
        // Comparaison texte : un CAST dans le WHERE peut être évalué avant le filtre sur key
        return 'SELECT ps.page_id AS page_id, CAST(ps.value AS SIGNED) AS nb
        FROM page_statistique ps
        JOIN page p ON p.id = ps.page_id
        WHERE ps.key = :key
        AND p.status = :status
        AND ps.value <> \'0\'
        ORDER BY nb DESC
        LIMIT ' . $limit;
    }
}
