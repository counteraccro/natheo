<?php

declare(strict_types=1);
/**
 * Repository des brouillons de pages publiées
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Repository\Admin\Content\Page;

use App\Entity\Admin\Content\Page\PageDraft;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PageDraft>
 *
 * @method PageDraft|null find($id, $lockMode = null, $lockVersion = null)
 * @method PageDraft|null findOneBy(array $criteria, array $orderBy = null)
 * @method PageDraft[]    findAll()
 * @method PageDraft[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PageDraftRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PageDraft::class);
    }

    public function save(PageDraft $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(PageDraft $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Brouillons dont les données contiennent $text, à vérifier ensuite sur leur contenu décodé
     * @param string $text
     * @return PageDraft[]
     */
    public function findContaining(string $text): array
    {
        return $this->createQueryBuilder(PageDraft::DEFAULT_ALIAS)
            ->where('JSON_TEXT(' . PageDraft::DEFAULT_ALIAS . '.data) LIKE :text')
            ->setParameter('text', '%' . addcslashes($text, '%_\\') . '%')
            ->getQuery()
            ->getResult();
    }
}
