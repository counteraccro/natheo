<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Répository pour les tags
 */

namespace App\Repository\Admin\Content\Tag;

use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\Content\Tag\Tag;
use App\Entity\Admin\Content\Tag\TagTranslation;
use App\Repository\Trait\AdminCollectionQueryTrait;
use App\Repository\Trait\TranslatedFieldQueryTrait;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use App\Repository\Trait\AdminSearchQueryTrait;

/**
 * @extends ServiceEntityRepository<Tag>
 *
 * @method Tag|null find($id, $lockMode = null, $lockVersion = null)
 * @method Tag|null findOneBy(array $criteria, array $orderBy = null)
 * @method Tag[]    findAll()
 * @method Tag[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TagRepository extends ServiceEntityRepository
{
    use AdminCollectionQueryTrait;
    use TranslatedFieldQueryTrait;
    use AdminSearchQueryTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Tag::class);
    }

    public function save(Tag $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Tag $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Page de la collection d'administration. Chaque ligne vaut [0 => Tag, 'label' => libellé de $locale, à défaut
     * de $defaultLocale, 'pageCount' => nombre de pages, 'authorId', 'authorLogin'] ; l'auteur du tag reste un
     * proxy non chargé, seuls son identifiant et son login sont lus
     * @param AdminCollectionQuery $query
     * @param string $locale
     * @param string $defaultLocale
     * @return Paginator
     */
    public function getAdminCollection(AdminCollectionQuery $query, string $locale, string $defaultLocale): Paginator
    {
        $qb = $this->createQueryBuilder('tag')
            ->addSelect('author.id AS authorId', 'author.login AS authorLogin', 'SIZE(tag.pages) AS pageCount')
            ->leftJoin('tag.user', 'author');

        $label = $this->joinTranslatedField($qb, 'tag.tagTranslations', 'label', $locale, $defaultLocale);
        $qb->addSelect($label . ' AS label');

        return $this->paginateAdminCollection(
            $qb,
            $query,
            [
                'id' => 'tag.id',
                'label' => $label,
                'color' => 'tag.color',
                'createdAt' => 'tag.createdAt',
                'updatedAt' => 'tag.updateAt',
            ],
            'tag.disabled',
            'tag.id',
            'tag.user',
            orderFields: ['label' => 'label'],
        );
    }

    /**
     * Tags des pages $ids triés par libellé, libellé dans $locale, à défaut dans $defaultLocale
     * @param int[] $ids
     * @param string $locale
     * @param string $defaultLocale
     * @return list<array{pageId: int, id: int, label: ?string, color: string, disabled: bool}>
     */
    public function findSummariesByPages(array $ids, string $locale, string $defaultLocale): array
    {
        if ($ids === []) {
            return [];
        }
        $qb = $this->createQueryBuilder('tag')
            ->select('page.id AS pageId', 'tag.id', 'tag.color', 'tag.disabled')
            ->innerJoin('tag.pages', 'page')
            ->where('page.id IN (:ids)')
            ->setParameter('ids', $ids);
        $label = $this->joinTranslatedField($qb, 'tag.tagTranslations', 'label', $locale, $defaultLocale);
        return $qb
            ->addSelect($label . ' AS label')
            ->orderBy('label', 'ASC')
            ->addOrderBy('tag.id', 'ASC')
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * Retourne le nombre de pages auxquelles le tag est rattaché
     * @param Tag $tag
     * @return int
     */
    public function countPages(Tag $tag): int
    {
        return (int) $this->createQueryBuilder('t')
            ->select('COUNT(p.id)')
            ->innerJoin('t.pages', 'p')
            ->where('t.id = :id')
            ->setParameter('id', $tag->getId())
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Recherche dans les tags
     * @param string $search
     * @param string $locale
     * @param int $page
     * @param int $limit
     * @return Paginator
     */
    public function search(string $search, string $locale, int $page, int $limit): Paginator
    {
        $query = $this->createQueryBuilder(Tag::DEFAULT_ALIAS);

        $query
            ->join(Tag::DEFAULT_ALIAS . '.tagTranslations', TagTranslation::DEFAULT_ALIAS)
            ->orWhere(
                TagTranslation::DEFAULT_ALIAS .
                    '.label like :search AND ' .
                    TagTranslation::DEFAULT_ALIAS .
                    '.locale = :locale',
            )
            ->setParameter('search', '%' . $search . '%')
            ->setParameter('locale', $locale);

        $paginator = new Paginator($query->getQuery(), true);
        $paginator
            ->getQuery()
            ->setFirstResult($limit * ($page - 1))
            ->setMaxResults($limit);
        return $paginator;
    }

    /**
     * Page de la recherche globale : tags dont le libellé de $locale contient $term. Chaque ligne vaut ['id',
     * 'title' (libellé de $locale, à défaut de $defaultLocale), 'authorId', 'authorLogin', 'createdAt', 'updatedAt']
     * @param string $term
     * @param string $locale
     * @param string $defaultLocale
     * @param int $page
     * @param int $limit
     * @return Paginator
     */
    public function getAdminSearchResults(
        string $term,
        string $locale,
        string $defaultLocale,
        int $page,
        int $limit,
    ): Paginator {
        $qb = $this->createQueryBuilder('tag')
            ->select(
                'tag.id AS id',
                'tag.createdAt AS createdAt',
                'tag.updateAt AS updatedAt',
                'author.id AS authorId',
                'author.login AS authorLogin',
            )
            ->leftJoin('tag.user', 'author');
        $title = $this->joinTranslatedField($qb, 'tag.tagTranslations', 'label', $locale, $defaultLocale);
        $qb->addSelect($title . ' AS title')->andWhere(
            'EXISTS (SELECT search_label.id FROM ' .
                TagTranslation::class .
                ' search_label WHERE search_label.tag = tag AND search_label.locale = :locale AND ' .
                $this->searchCondition('search_label.label') .
                ')',
        );
        return $this->paginateSearch($qb, $term, 'tag.updateAt', 'tag.id', $page, $limit);
    }
}
