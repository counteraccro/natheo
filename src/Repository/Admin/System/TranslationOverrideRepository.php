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
