<?php

declare(strict_types=1);

namespace App\Repository\Admin;

use App\Entity\Admin\Notification;
use App\Dto\Api\Admin\AdminCollectionQuery;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Notification>
 *
 * @method Notification|null find($id, $lockMode = null, $lockVersion = null)
 * @method Notification|null findOneBy(array $criteria, array $orderBy = null)
 * @method Notification[]    findAll()
 * @method Notification[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class NotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Notification::class);
    }

    public function save(Notification $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Notification $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Notifications d'un utilisateur, de la plus récente à la plus ancienne
     * @param int $userId
     * @param bool|null $read null pour toutes
     * @param AdminCollectionQuery $query
     * @return Paginator<Notification>
     */
    public function getAdminCollection(int $userId, ?bool $read, AdminCollectionQuery $query): Paginator
    {
        $alias = Notification::DEFAULT_ALIAS;
        $qb = $this->createQueryBuilder($alias)
            ->andWhere('IDENTITY(' . $alias . '.user) = :user')
            ->setParameter('user', $userId)
            ->orderBy($alias . '.createdAt', \SortDirection::Descending)
            ->addOrderBy($alias . '.id', \SortDirection::Descending)
            ->setFirstResult(max(0, $query->limit * ($query->page - 1)))
            ->setMaxResults($query->limit);
        if ($read !== null) {
            $qb->andWhere($alias . '.read = :read')->setParameter('read', $read);
        }
        return (new Paginator($qb->getQuery(), false))->setUseOutputWalkers(false);
    }

    /**
     * Notification d'un utilisateur, null si elle appartient à un autre
     * @param int $id
     * @param int $userId
     * @return Notification|null
     */
    public function findOneOfUser(int $id, int $userId): ?Notification
    {
        return $this->createQueryBuilder(Notification::DEFAULT_ALIAS)
            ->andWhere(Notification::DEFAULT_ALIAS . '.id = :id')
            ->andWhere('IDENTITY(' . Notification::DEFAULT_ALIAS . '.user) = :user')
            ->setParameter('id', $id)
            ->setParameter('user', $userId)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Nombre de notifications non lues d'un utilisateur
     * @param int $userId
     * @return int
     */
    public function countUnread(int $userId): int
    {
        return (int) $this->createQueryBuilder(Notification::DEFAULT_ALIAS)
            ->select('COUNT(' . Notification::DEFAULT_ALIAS . '.id)')
            ->andWhere('IDENTITY(' . Notification::DEFAULT_ALIAS . '.user) = :user')
            ->andWhere(Notification::DEFAULT_ALIAS . '.read = false')
            ->setParameter('user', $userId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Marque lues toutes les notifications non lues d'un utilisateur
     * @param int $userId
     * @return int nombre de notifications modifiées
     */
    public function markAllRead(int $userId): int
    {
        return (int) $this->getEntityManager()
            ->createQuery(
                'UPDATE ' .
                    Notification::class .
                    ' n SET n.read = true WHERE IDENTITY(n.user) = :user AND n.read = false',
            )
            ->setParameter('user', $userId)
            ->execute();
    }

    /**
     * Supprime les notifications lues créées avant une date
     * @param \DateTimeImmutable $before
     * @param int|null $userId null pour tous les utilisateurs
     * @return int nombre de notifications supprimées
     */
    public function purgeRead(\DateTimeImmutable $before, ?int $userId = null): int
    {
        $dql = 'DELETE FROM ' . Notification::class . ' n WHERE n.read = true AND n.createdAt < :before';
        if ($userId !== null) {
            $dql .= ' AND IDENTITY(n.user) = :user';
        }
        $query = $this->getEntityManager()->createQuery($dql)->setParameter('before', $before);
        if ($userId !== null) {
            $query->setParameter('user', $userId);
        }
        return (int) $query->execute();
    }
}
