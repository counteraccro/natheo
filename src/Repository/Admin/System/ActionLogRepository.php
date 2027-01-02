<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Repository du journal des actions du back-office
 */

namespace App\Repository\Admin\System;

use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Dto\Api\Admin\System\ActionLogFilters;
use App\Entity\Admin\System\ActionLog;
use App\Repository\Trait\AdminCollectionQueryTrait;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ActionLog>
 */
class ActionLogRepository extends ServiceEntityRepository
{
    use AdminCollectionQueryTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ActionLog::class);
    }

    /**
     * @param ActionLog $entity
     * @param bool $flush
     * @return void
     */
    public function save(ActionLog $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Supprime par lots les actions créées avant une date, les plus anciennes d'abord
     * @param \DateTimeImmutable $before
     * @param int $batchSize nombre de lignes supprimées par requête
     * @return int nombre d'actions supprimées
     */
    public function purgeBefore(\DateTimeImmutable $before, int $batchSize = 1000): int
    {
        $deleted = 0;
        do {
            $ids = $this->createQueryBuilder('a')
                ->select('a.id')
                ->where('a.createdAt < :before')
                ->setParameter('before', $before)
                ->orderBy('a.createdAt', \SortDirection::Ascending)
                ->setMaxResults($batchSize)
                ->getQuery()
                ->getSingleColumnResult();
            if ($ids === []) {
                break;
            }
            $deleted += (int) $this->getEntityManager()
                ->createQuery('DELETE FROM ' . ActionLog::class . ' a WHERE a.id IN (:ids)')
                ->setParameter('ids', $ids)
                ->execute();
        } while (count($ids) === $batchSize);

        return $deleted;
    }

    /**
     * Page du journal en lignes scalaires, de la plus récente à la plus ancienne
     * @param AdminCollectionQuery $query
     * @param ActionLogFilters $filters
     * @return Paginator
     */
    public function getAdminCollection(AdminCollectionQuery $query, ActionLogFilters $filters): Paginator
    {
        $qb = $this->createAdminQueryBuilder();
        if ($filters->userId !== null) {
            $qb->andWhere('IDENTITY(a.user) = :user')->setParameter('user', $filters->userId);
        }
        foreach (['module', 'action', 'resource', 'resourceId'] as $field) {
            if ($filters->$field !== null) {
                $qb->andWhere('a.' . $field . ' = :' . $field)->setParameter($field, $filters->$field);
            }
        }
        if ($filters->from !== null) {
            $qb->andWhere('a.createdAt >= :from')->setParameter('from', $filters->from->setTime(0, 0));
        }
        if ($filters->to !== null) {
            $qb->andWhere('a.createdAt < :to')->setParameter('to', $filters->to->setTime(0, 0)->modify('+1 day'));
        }

        return $this->paginateAdminCollection(
            $qb,
            $query,
            ['id' => 'a.id', 'label' => 'a.label', 'resourceId' => 'a.resourceId', 'createdAt' => 'a.createdAt'],
            null,
            'a.id',
        );
    }

    /**
     * Une action en ligne scalaire, null si elle n'existe pas
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function findAdminItem(int $id): ?array
    {
        $row = $this->createAdminQueryBuilder()
            ->andWhere('a.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
        return is_array($row) ? $row : null;
    }

    /**
     * Valeurs présentes dans le journal pour les listes de filtres
     * @return array{users: list<array{id: int, login: string}>, modules: string[], actions: string[]}
     */
    public function getFilterValues(): array
    {
        $users = $this->createQueryBuilder('a')
            ->select('u.id', 'u.login')
            ->innerJoin('a.user', 'u')
            ->distinct()
            ->orderBy('u.login', \SortDirection::Ascending)
            ->getQuery()
            ->getArrayResult();
        $column = fn(string $field) => array_column(
            $this->createQueryBuilder('a')
                ->select('a.' . $field)
                ->distinct()
                ->orderBy('a.' . $field, \SortDirection::Ascending)
                ->getQuery()
                ->getArrayResult(),
            $field,
        );

        return [
            'users' => array_map(
                fn(array $user) => ['id' => (int) $user['id'], 'login' => (string) $user['login']],
                $users,
            ),
            'modules' => $column('module'),
            'actions' => $column('action'),
        ];
    }

    /**
     * Colonnes lues par l'administration, utilisateurs en scalaires
     * @return QueryBuilder
     */
    private function createAdminQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('a')
            ->select(
                'a.id',
                'a.module',
                'a.action',
                'a.resource',
                'a.resourceId',
                'a.label',
                'a.ip',
                'a.changes',
                'a.createdAt',
                'u.id AS userId',
                'u.login AS userLogin',
                'i.id AS impersonatorId',
                'i.login AS impersonatorLogin',
            )
            ->leftJoin('a.user', 'u')
            ->leftJoin('a.impersonator', 'i');
    }
}
