<?php

declare(strict_types=1);
/**
 * Traitement des résultats des reqyêtes Postgres
 * @author Gourdon Aymeric
 * @version 1.0
 */
namespace App\Service\Global\Database\QueryResult;

use App\Service\Global\Database\QueryResult\RawResultQueryInterface;

class RawResultPostgresQuery implements RawResultQueryInterface
{

    /**
     * @inheritDoc
     */
    public static function getResultExistTable(array $result): bool
    {
        if (isset($result['result'][0]['exists'])) {
            return $result['result'][0]['exists'];
        }
        return false;
    }
}
