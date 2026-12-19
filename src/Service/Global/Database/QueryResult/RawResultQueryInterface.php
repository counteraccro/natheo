<?php

declare(strict_types=1);
/**
 * Interface du traitement des résultats de RawQuery en fonction du SGBD
 * @author Gourdon Aymeric
 * @version 1.0
 */
namespace App\Service\Global\Database\QueryResult;


interface RawResultQueryInterface
{

    /**
     * Renvoi true si la table existe, false sinon
     * @param array $result
     * @return bool
     */
    public static function getResultExistTable(array $result): bool;
}
