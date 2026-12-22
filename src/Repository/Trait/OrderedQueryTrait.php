<?php

declare(strict_types=1);
/**
 * Direction de tri des requêtes
 * @author Gourdon Aymeric
 * @version 1.1
 */

namespace App\Repository\Trait;

trait OrderedQueryTrait
{
    /**
     * Convertit une direction de tri reçue en chaîne ('asc' / 'desc', casse indifférente) en SortDirection
     * Toute autre valeur renvoie $default
     * @param string|null $order
     * @param \SortDirection $default
     * @return \SortDirection
     */
    protected function toSortDirection(
        ?string $order,
        \SortDirection $default = \SortDirection::Descending,
    ): \SortDirection {
        return match (strtoupper((string) $order)) {
            'ASC' => \SortDirection::Ascending,
            'DESC' => \SortDirection::Descending,
            default => $default,
        };
    }
}
