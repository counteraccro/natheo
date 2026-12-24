<?php

declare(strict_types=1);
/**
 * Class Qui permet d'obtenir des requêtes SQL venant de postgres
 * @author Gourdon Aymeric
 * @version 1.2
 */

namespace App\Service\Global\Database\Query;

class RawPostgresQuery implements RawQueryInterface
{
    /**
     * @inheritDoc
     */
    public static function getQueryExistTable(bool $withSchema = true): string
    {
        $sqlSchema = $withSchema ? ':schema' : 'current_schema()';

        return 'SELECT EXISTS (
            SELECT FROM information_schema.tables WHERE table_schema = ' .
            $sqlSchema .
            '
            AND table_name = :table
            )';
    }
}
