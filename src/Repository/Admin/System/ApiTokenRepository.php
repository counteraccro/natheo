<?php

declare(strict_types=1);

namespace App\Repository\Admin\System;

use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\System\ApiToken;
use App\Enum\Admin\System\ApiToken\ApiTokenScope;
use App\Repository\Trait\AdminCollectionQueryTrait;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ApiToken>
 */
class ApiTokenRepository extends ServiceEntityRepository
{
    use AdminCollectionQueryTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ApiToken::class);
    }

    /**
     * @param ApiToken $entity
     * @param bool $flush
     * @return void
     */
    public function save(ApiToken $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @param ApiToken $entity
     * @param bool $flush
     * @return void
     */
    public function remove(ApiToken $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Page de la collection d'administration, sans les tokens internes ni le hash des valeurs
     * @param AdminCollectionQuery $query
     * @param ApiTokenScope|null $scope
     * @return Paginator
     */
    public function getAdminCollection(AdminCollectionQuery $query, ?ApiTokenScope $scope): Paginator
    {
        $qb = $this->createQueryBuilder('t')
            ->select(
                't.id',
                't.name',
                't.comment',
                't.scope',
                't.roles',
                't.expiresAt',
                't.disabled',
                't.lastUsedAt',
                't.createdAt',
                't.updateAt',
            )
            ->where('t.internal = false');
        if ($scope !== null) {
            $qb->andWhere('t.scope = :scope')->setParameter('scope', $scope->value);
        }

        return $this->paginateAdminCollection(
            $qb,
            $query,
            [
                'id' => 't.id',
                'name' => 't.name',
                'createdAt' => 't.createdAt',
                'lastUsedAt' => 't.lastUsedAt',
                'expiresAt' => 't.expiresAt',
            ],
            't.disabled',
            't.id',
        );
    }
}
