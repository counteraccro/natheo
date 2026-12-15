<?php

declare(strict_types=1);
/**
 * Interface des RawQuery en fonction du SGBD
 * @author Gourdon Aymeric
 * @version 1.0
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

    /**
     * Permet d'obtenir la liste des bases de données
     * @return string
     */
    public static function getQueryAllDatabase(): string;

    /**
     * Check si la connexion est bonne ou non
     * @return string
     */
    public static function getQueryCheckConnexion(): string;

    /**
     * Calcul une somme de value en fonction d'une Key
     * @return string
     */
    public static function getQueryTotalStatByKey(): string;

    /**
     * Retourne les ids des pages publiées ayant au moins 1 vue, triés par la valeur (numérique) d'une statistique
     * @param int $limit
     * @return string
     */
    public static function getQueryPageMostViewedByKey(int $limit): string;
}
