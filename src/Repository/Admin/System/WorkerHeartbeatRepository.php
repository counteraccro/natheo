<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Repository des signes de vie des commandes messenger:consume
 */

namespace App\Repository\Admin\System;

use App\Entity\Admin\System\WorkerHeartbeat;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WorkerHeartbeat>
 */
class WorkerHeartbeatRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WorkerHeartbeat::class);
    }

    /**
     * Enregistre un signe de vie sans passer par l'EntityManager, partagé avec le traitement des messages
     * @param string $transport
     * @param \DateTimeImmutable $date
     * @return void
     * @throws Exception
     */
    public function record(string $transport, \DateTimeImmutable $date): void
    {
        $connection = $this->getEntityManager()->getConnection();
        $table = $this->getClassMetadata()->getTableName();
        $types = ['seen_at' => Types::DATETIME_IMMUTABLE];

        if ($connection->update($table, ['seen_at' => $date], ['transport' => $transport], $types) > 0) {
            return;
        }
        try {
            $connection->insert($table, ['transport' => $transport, 'seen_at' => $date], $types);
        } catch (UniqueConstraintViolationException) {
            // Déjà enregistré dans la même seconde
        }
    }

    /**
     * Dernier signe de vie du transport, null s'il n'a jamais été traité
     * @param string $transport
     * @return \DateTimeImmutable|null
     */
    public function findSeenAt(string $transport): ?\DateTimeImmutable
    {
        return $this->find($transport)?->getSeenAt();
    }
}
