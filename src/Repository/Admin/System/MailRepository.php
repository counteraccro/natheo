<?php

declare(strict_types=1);

namespace App\Repository\Admin\System;

use App\Entity\Admin\System\Mail;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Mail>
 *
 * @method Mail|null find($id, $lockMode = null, $lockVersion = null)
 * @method Mail|null findOneBy(array $criteria, array $orderBy = null)
 * @method Mail[]    findAll()
 * @method Mail[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class MailRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Mail::class);
    }

    public function save(Mail $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Mail $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Retourne un email en fonction de sa clé
     * @param string $key
     * @return Mail
     * @throws NoResultException
     * @throws NonUniqueResultException
     */
    public function findByKey(string $key): Mail
    {
        return $this->createQueryBuilder(Mail::DEFAULT_ALIAS)
            ->andWhere(Mail::DEFAULT_ALIAS . '.key = :key')
            ->setParameter('key', $key)
            ->getQuery()
            ->getSingleResult();
    }
}
