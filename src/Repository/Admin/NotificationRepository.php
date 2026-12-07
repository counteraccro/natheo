<?php

declare(strict_types=1);

namespace App\Repository\Admin;

use App\Entity\Admin\Notification;
use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\System\User;
use App\Service\Global\Database\RawQueryManager;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Exception;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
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
     * Retourne le nombre de notifications en fonction du User
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function getNbByUser(User $user)
    {
        return $this->createQueryBuilder(Notification::DEFAULT_ALIAS)
            ->select('count(' . Notification::DEFAULT_ALIAS . '.id)')
            ->andWhere(Notification::DEFAULT_ALIAS . '.user = :user')
            ->setParameter('user', $user)
            ->andWhere('COALESCE(' . Notification::DEFAULT_ALIAS . '.read, FALSE) = FALSE')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Retourne une liste de notification d'un utilisateur paginé
     * @param int $page
     * @param int $limit
     * @param User $user
     * @param bool $onlyNotRead
     * @return Paginator
     */
    public function getByUserPaginate(int $page, int $limit, User $user, bool $onlyNotRead): Paginator
    {
        $query = $this->createQueryBuilder(Notification::DEFAULT_ALIAS)
            ->andWhere(Notification::DEFAULT_ALIAS . '.user = :user')
            ->setParameter('user', $user)
            ->orderBy(Notification::DEFAULT_ALIAS . '.createdAt', \SortDirection::Descending);

        if ($onlyNotRead) {
            $query->andWhere('COALESCE(' . Notification::DEFAULT_ALIAS . '.read, FALSE) = FALSE');
        }

        $paginator = new Paginator($query->getQuery(), true);
        $paginator
            ->getQuery()
            ->setFirstResult($limit * ($page - 1))
            ->setMaxResults($limit);
        return $paginator;
    }

    /**
     * Supprime les notifications lues en fonction du nombre de jours et de l'utilisateur
     * @param int $nbDay
     * @param int $userId
     * @param RawQueryManager $rawQueryManager
     * @return void
     * @throws Exception
     */
    public function removeAfterDay(int $nbDay, int $userId, RawQueryManager $rawQueryManager): void
    {
        $connection = $this->getEntityManager()->getConnection();
        $table = $connection->getDatabasePlatform()->quoteSingleIdentifier($this->getClassMetadata()->getTableName());
        $sql = $rawQueryManager->getQueryPurgeNotification($table);
        $statment = $connection->prepare($sql);
        $statment->bindValue('nb_day', $nbDay);
        $statment->bindValue('user_id', $userId);
        $statment->executeStatement();
    }

    /**
     * Met en status lu l'ensemble des notifications non lu de l'utilisateur
     * @param User $user
     * @return void
     */
    public function readAll(User $user): void
    {
        $query = $this->createQueryBuilder(Notification::DEFAULT_ALIAS)
            ->andWhere(Notification::DEFAULT_ALIAS . '.user = :user')
            ->setParameter('user', $user)
            ->andWhere('COALESCE(' . Notification::DEFAULT_ALIAS . '.read, FALSE) = FALSE');

        $result = $query->getQuery()->getResult();
        /** @var Notification $notification */
        foreach ($result as $notification) {
            $notification->setRead(true);
        }
        $this->getEntityManager()->flush();
    }

    /**
     * Retourne le nombre de notifications pour le user et la date envoyé en paramètre
     * @param User $user
     * @param \DateTimeImmutable $date
     * @return int
     */
    public function getNbNotificationByUserDateCreation(User $user, \DateTimeImmutable $date): int
    {
        $startDate = $date->setTime(0, 0, 0);
        $endDate = $date->setTime(23, 59, 59);

        return $this->createQueryBuilder(Notification::DEFAULT_ALIAS)
            ->select('COUNT(' . Notification::DEFAULT_ALIAS . '.id)')
            ->andWhere(Notification::DEFAULT_ALIAS . '.user = :user')
            ->setParameter('user', $user)
            ->andWhere(Notification::DEFAULT_ALIAS . '.createdAt >= :start')
            ->andWhere(Notification::DEFAULT_ALIAS . '.createdAt <= :end')
            ->setParameter('start', $startDate)
            ->setParameter('end', $endDate)
            ->getQuery()
            ->getSingleScalarResult();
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
