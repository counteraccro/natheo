<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Repository de l'historique des tâches en arrière-plan
 */

namespace App\Repository\Admin\System;

use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Dto\Api\Admin\System\BackgroundTaskFilters;
use App\Entity\Admin\System\BackgroundTask;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskStatus;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskType;
use App\Repository\Trait\AdminCollectionQueryTrait;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BackgroundTask>
 */
class BackgroundTaskRepository extends ServiceEntityRepository
{
    use AdminCollectionQueryTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BackgroundTask::class);
    }

    /**
     * Ajoute une tâche en attente sans passer par l'EntityManager, partagé avec le code qui la demande
     * @param BackgroundTaskType $type
     * @param string|null $label
     * @param \DateTimeImmutable $date
     * @return int identifiant de la tâche
     * @throws Exception
     */
    public function insert(BackgroundTaskType $type, ?string $label, \DateTimeImmutable $date): int
    {
        $connection = $this->getEntityManager()->getConnection();
        $connection->insert(
            $this->getClassMetadata()->getTableName(),
            [
                'type' => $type->value,
                'label' => $label === null ? null : mb_substr($label, 0, 255),
                'status' => BackgroundTaskStatus::WAITING->value,
                'attempts' => 0,
                'created_at' => $date,
            ],
            ['created_at' => Types::DATETIME_IMMUTABLE],
        );
        return (int) $connection->lastInsertId();
    }

    /**
     * Enregistre le début d'un essai
     * @param int $id
     * @param string $source valeur de BackgroundTaskSource
     * @param \DateTimeImmutable $date
     * @return void
     * @throws Exception
     */
    public function start(int $id, string $source, \DateTimeImmutable $date): void
    {
        $this->getEntityManager()
            ->getConnection()
            ->executeStatement(
                'UPDATE ' .
                    $this->getClassMetadata()->getTableName() .
                    ' SET status = :status, source = :source, attempts = attempts + 1, started_at = :date, ' .
                    'finished_at = NULL WHERE id = :id',
                ['status' => BackgroundTaskStatus::RUNNING->value, 'source' => $source, 'date' => $date, 'id' => $id],
                ['date' => Types::DATETIME_IMMUTABLE],
            );
    }

    /**
     * @param int $id
     * @param string $label
     * @return void
     * @throws Exception
     */
    public function relabel(int $id, string $label): void
    {
        $this->getEntityManager()
            ->getConnection()
            ->update($this->getClassMetadata()->getTableName(), ['label' => mb_substr($label, 0, 255)], ['id' => $id]);
    }

    /**
     * @param int $id
     * @return string|null null pour une tâche absente ou sans libellé
     * @throws Exception
     */
    public function findLabel(int $id): ?string
    {
        $label = $this->getEntityManager()
            ->getConnection()
            ->fetchOne('SELECT label FROM ' . $this->getClassMetadata()->getTableName() . ' WHERE id = ?', [$id]);
        return is_string($label) ? $label : null;
    }

    /**
     * Enregistre le résultat d'un essai
     * @param int $id
     * @param BackgroundTaskStatus $status
     * @param string|null $error
     * @param \DateTimeImmutable $date
     * @return void
     * @throws Exception
     */
    public function finish(int $id, BackgroundTaskStatus $status, ?string $error, \DateTimeImmutable $date): void
    {
        $this->getEntityManager()
            ->getConnection()
            ->update(
                $this->getClassMetadata()->getTableName(),
                ['status' => $status->value, 'error' => $error, 'finished_at' => $date],
                ['id' => $id],
                ['finished_at' => Types::DATETIME_IMMUTABLE],
            );
    }

    /**
     * Supprime les tâches demandées avant une date, quel que soit leur état
     * @param \DateTimeImmutable $before
     * @return int nombre de tâches supprimées
     */
    public function purgeBefore(\DateTimeImmutable $before): int
    {
        return (int) $this->createQueryBuilder('t')
            ->delete()
            ->where('t.createdAt < :before')
            ->setParameter('before', $before)
            ->getQuery()
            ->execute();
    }

    /**
     * Page de l'historique en lignes scalaires, de la tâche la plus récente à la plus ancienne
     * @param AdminCollectionQuery $query
     * @param BackgroundTaskFilters $filters
     * @return Paginator
     */
    public function getAdminCollection(AdminCollectionQuery $query, BackgroundTaskFilters $filters): Paginator
    {
        $qb = $this->createAdminQueryBuilder();
        foreach (['type', 'status'] as $field) {
            if ($filters->$field !== null) {
                $qb->andWhere('t.' . $field . ' = :' . $field)->setParameter($field, $filters->$field->value);
            }
        }
        return $this->paginateAdminCollection(
            $qb,
            $query,
            ['id' => 't.id', 'label' => 't.label', 'createdAt' => 't.createdAt'],
            null,
            't.id',
        );
    }

    /**
     * Une tâche en ligne scalaire, null si elle n'existe pas
     * @param int $id
     * @return array<string, mixed>|null
     */
    public function findAdminItem(int $id): ?array
    {
        $row = $this->createAdminQueryBuilder()
            ->andWhere('t.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
        return is_array($row) ? $row : null;
    }

    /**
     * @return QueryBuilder
     */
    private function createAdminQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('t')->select(
            't.id',
            't.type',
            't.label',
            't.status',
            't.source',
            't.attempts',
            't.error',
            't.createdAt',
            't.startedAt',
            't.finishedAt',
        );
    }
}
