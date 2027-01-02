<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Repository des traductions modifiées depuis le back-office
 */

namespace App\Repository\Admin\System;

use App\Entity\Admin\System\TranslationOverride;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TranslationOverride>
 */
class TranslationOverrideRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TranslationOverride::class);
    }

    /**
     * Surcharges d'une langue, tous domaines confondus
     * @param string $locale
     * @return array<int, array{domain: string, key: string, value: string}>
     */
    public function findValuesByLocale(string $locale): array
    {
        return $this->createQueryBuilder('t')
            ->select('t.domain AS domain', 't.key AS key', 't.value AS value')
            ->where('t.locale = :locale')
            ->setParameter('locale', $locale)
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * Surcharges d'un domaine dans une langue, avec leur auteur, triées par clé
     * @param string $domain
     * @param string $locale
     * @return array<int, array{key: string, value: string, updatedAt: \DateTimeImmutable, authorId: ?int,
     *     authorLogin: ?string}>
     */
    public function findByDomainAndLocale(string $domain, string $locale): array
    {
        return $this->createQueryBuilder('t')
            ->select(
                't.key AS key',
                't.value AS value',
                't.updatedAt AS updatedAt',
                'u.id AS authorId',
                'u.login AS authorLogin',
            )
            ->leftJoin('t.updatedBy', 'u')
            ->where('t.domain = :domain')
            ->andWhere('t.locale = :locale')
            ->setParameter('domain', $domain)
            ->setParameter('locale', $locale)
            ->orderBy('t.key', \SortDirection::Ascending)
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * Clés modifiées de tous les domaines, pour compter les surcharges et les orphelines
     * @return array<int, array{domain: string, locale: string, key: string, value: string}>
     */
    public function findAllKeys(): array
    {
        return $this->createQueryBuilder('t')
            ->select('t.domain AS domain', 't.locale AS locale', 't.key AS key', 't.value AS value')
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * @param TranslationOverride $entity
     * @param bool $flush
     * @return void
     */
    public function save(TranslationOverride $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @param TranslationOverride $entity
     * @param bool $flush
     * @return void
     */
    public function remove(TranslationOverride $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
