<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Résultat d'une purge
 */

namespace App\Dto\Global;

final readonly class PurgeResult
{
    /**
     * @param int $days durée de conservation, 0 quand la purge est arrêtée
     * @param int $count nombre de lignes supprimées
     */
    public function __construct(public int $days, public int $count) {}
}
