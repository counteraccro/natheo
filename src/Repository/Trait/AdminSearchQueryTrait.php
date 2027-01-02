<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Recherche globale du back-office : motif LIKE échappé et page de résultats triée par date de modification
 */

namespace App\Repository\Trait;

use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

trait AdminSearchQueryTrait
{
    use LikeQueryTrait;

    /**
     * Condition « $path contient le terme », sans tenir compte de la casse ; le motif est le paramètre :search_term
     * @param string $path chemin DQL d'un champ texte
     * @return string
     */
    protected function searchCondition(string $path): string
    {
        return 'LOWER(' . $path . ') LIKE :search_term';
    }

    /**
     * Applique le motif du terme, trie par date de modification puis identifiant et pagine
     * @param QueryBuilder $qb requête sans collection jointe
     * @param string $term
     * @param string $updatedAt chemin DQL de la date de modification
     * @param string $id chemin DQL de l'identifiant
     * @param int $page
     * @param int $limit
     * @return Paginator
     */
    protected function paginateSearch(
        QueryBuilder $qb,
        string $term,
        string $updatedAt,
        string $id,
        int $page,
        int $limit,
    ): Paginator {
        $qb->setParameter('search_term', '%' . $this->escapeLike(mb_strtolower($term)) . '%')
            ->orderBy($updatedAt, \SortDirection::Descending)
            ->addOrderBy($id, \SortDirection::Descending)
            ->setFirstResult(max(0, $limit * ($page - 1)))
            ->setMaxResults($limit);
        return (new Paginator($qb->getQuery(), false))->setUseOutputWalkers(false);
    }
}
