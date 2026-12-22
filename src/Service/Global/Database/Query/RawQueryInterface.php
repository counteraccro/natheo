<?php

declare(strict_types=1);
/**
 * Interface des RawQuery en fonction du SGBD
 * @author Gourdon Aymeric
 * @version 1.1
 */

namespace App\Service\Global\Database\Query;

interface RawQueryInterface
{
    /**
     * Vérifie si une table existe dans la base de données
     * Paramètres attendus à l'exécution : table, et schema si $withSchema vaut true
     * @param bool $withSchema
     * @return string
     */
    public static function getQueryExistTable(bool $withSchema = true): string;
}
