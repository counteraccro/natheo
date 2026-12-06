<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Requêtes des sauvegardes automatiques des pages
 */

namespace App\Repository\Admin\Content\Page;

use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageRevision;
use App\Entity\Admin\System\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PageRevision>
 */
class PageRevisionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PageRevision::class);
    }

    /**
     * @param PageRevision $entity
     * @param bool $flush
     * @return void
     */
    public function save(PageRevision $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Révisions de $page, ou de la page pas encore créée de $user quand $page est null, les plus récentes en
     * premier, auteur lu en scalaires
     * @param Page|null $page
     * @param User $user
     * @return list<array{id: int, createdAt: \DateTimeImmutable, authorId: ?int, authorLogin: ?string}>
     */
    public function findSummaries(?Page $page, User $user): array
    {
        return $this->scope($page, $user)
            ->select('revision.id', 'revision.createdAt', 'author.id AS authorId', 'author.login AS authorLogin')
            ->leftJoin('revision.user', 'author')
            ->orderBy('revision.createdAt', 'DESC')
            ->addOrderBy('revision.id', 'DESC')
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * Supprime les révisions au-delà des $keep plus récentes de $page, ou de la page pas encore créée de $user
     * @param Page|null $page
     * @param User $user
     * @param int $keep
     * @return void
     */
    public function prune(?Page $page, User $user, int $keep): void
    {
        $ids = array_column(
            $this->scope($page, $user)
                ->select('revision.id')
                ->orderBy('revision.createdAt', 'DESC')
                ->addOrderBy('revision.id', 'DESC')
                ->setFirstResult($keep)
                ->getQuery()
                ->getArrayResult(),
            'id',
        );
        if ($ids === []) {
            return;
        }
        $this->createQueryBuilder('revision')
            ->delete()
            ->where('revision.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->execute();
    }

    /**
     * Rattache à $page les révisions de la page pas encore créée de $user
     * @param User $user
     * @param Page $page
     * @return void
     */
    public function adopt(User $user, Page $page): void
    {
        $this->createQueryBuilder('revision')
            ->update()
            ->set('revision.page', ':page')
            ->where('revision.page IS NULL')
            ->andWhere('revision.user = :user')
            ->setParameter('page', $page->getId())
            ->setParameter('user', $user->getId())
            ->getQuery()
            ->execute();
    }

    /**
     * Supprime les révisions de la page pas encore créée de $user
     * @param User $user
     * @return void
     */
    public function removeNewPageRevisions(User $user): void
    {
        $this->createQueryBuilder('revision')
            ->delete()
            ->where('revision.page IS NULL')
            ->andWhere('revision.user = :user')
            ->setParameter('user', $user->getId())
            ->getQuery()
            ->execute();
    }

    /**
     * @param Page|null $page
     * @param User $user
     * @return QueryBuilder
     */
    private function scope(?Page $page, User $user): QueryBuilder
    {
        $qb = $this->createQueryBuilder('revision');
        if ($page !== null) {
            return $qb->where('revision.page = :page')->setParameter('page', $page->getId());
        }
        return $qb
            ->where('revision.page IS NULL')
            ->andWhere('revision.user = :user')
            ->setParameter('user', $user->getId());
    }
}
