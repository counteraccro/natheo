<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Repository pour SQLManager
 */
namespace App\Repository\Admin\Tools;

use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\Tools\SqlManager;
use App\Repository\Trait\AdminCollectionQueryTrait;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SqlManager>
 *
 * @method SqlManager|null find($id, $lockMode = null, $lockVersion = null)
 * @method SqlManager|null findOneBy(array $criteria, array $orderBy = null)
 * @method SqlManager[]    findAll()
 * @method SqlManager[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class SqlManagerRepository extends ServiceEntityRepository
{
    use AdminCollectionQueryTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SqlManager::class);
    }

    /**
     * Sauvegarde
     * @param SqlManager $entity
     * @param bool $flush
     * @return void
     */
    public function save(SqlManager $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Supprime
     * @param SqlManager $entity
     * @param bool $flush
     * @return void
     */
    public function remove(SqlManager $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Page de la collection d'administration : requête et auteur lu en scalaires (authorId, authorLogin)
     * @param AdminCollectionQuery $query
     * @return Paginator
     */
    public function getAdminCollection(AdminCollectionQuery $query): Paginator
    {
        $qb = $this->createQueryBuilder('sql_query')
            ->addSelect('author.id AS authorId', 'author.login AS authorLogin')
            ->leftJoin('sql_query.user', 'author');

        return $this->paginateAdminCollection(
            $qb,
            $query,
            [
                'id' => 'sql_query.id',
                'name' => 'sql_query.name',
                'query' => 'sql_query.query',
                'createdAt' => 'sql_query.createdAt',
                'updatedAt' => 'sql_query.updatedAt',
            ],
            'sql_query.disabled',
            'sql_query.id',
            'sql_query.user',
        );
    }
}
