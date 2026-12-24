<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture des carrousels
 */

namespace App\Repository\Admin\Content\Carousel;

use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\Content\Carousel\Carousel;
use App\Entity\Admin\Content\Carousel\CarouselImageTranslation;
use App\Entity\Admin\Content\Carousel\CarouselTranslation;
use App\Repository\Trait\AdminCollectionQueryTrait;
use App\Repository\Trait\AdminSearchQueryTrait;
use App\Repository\Trait\LikeQueryTrait;
use App\Repository\Trait\TranslatedFieldQueryTrait;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Carousel>
 */
class CarouselRepository extends ServiceEntityRepository
{
    use AdminCollectionQueryTrait;
    use LikeQueryTrait;
    use TranslatedFieldQueryTrait;
    use AdminSearchQueryTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Carousel::class);
    }

    /**
     * Sauvegarde
     * @param Carousel $entity
     * @param bool $flush
     * @return void
     */
    public function save(Carousel $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Page de la collection d'administration. Chaque ligne vaut [0 => Carousel, 'title' => titre de $locale, à défaut
     * de $defaultLocale, 'imageCount', 'authorId', 'authorLogin'], l'auteur reste un proxy non chargé
     * @param AdminCollectionQuery $query
     * @param string $locale
     * @param string $defaultLocale
     * @return Paginator
     */
    public function getAdminCollection(AdminCollectionQuery $query, string $locale, string $defaultLocale): Paginator
    {
        $qb = $this->createQueryBuilder('carousel')
            ->addSelect(
                'author.id AS authorId',
                'author.login AS authorLogin',
                'SIZE(carousel.carouselImages) AS imageCount',
            )
            ->leftJoin('carousel.user', 'author');

        $title = $this->joinTranslatedField($qb, 'carousel.carouselTranslations', 'title', $locale, $defaultLocale);
        $qb->addSelect($title . ' AS title');

        return $this->paginateAdminCollection(
            $qb,
            $query,
            [
                'id' => 'carousel.id',
                'title' => $title,
                'createdAt' => 'carousel.createdAt',
                'updatedAt' => 'carousel.updateAt',
            ],
            'carousel.disabled',
            'carousel.id',
            'carousel.user',
            orderFields: ['title' => 'title'],
        );
    }

    /**
     * Page de la recherche globale : carrousels dont le titre ou une légende de $locale, ou le login de l'auteur,
     * contient $term. Chaque ligne vaut ['id', 'title' (titre de $locale, à défaut de $defaultLocale), 'authorId',
     * 'authorLogin', 'createdAt', 'updatedAt']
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
        $qb = $this->createQueryBuilder('carousel')
            ->select(
                'carousel.id AS id',
                'carousel.createdAt AS createdAt',
                'carousel.updateAt AS updatedAt',
                'author.id AS authorId',
                'author.login AS authorLogin',
            )
            ->leftJoin('carousel.user', 'author');
        $title = $this->joinTranslatedField($qb, 'carousel.carouselTranslations', 'title', $locale, $defaultLocale);
        $qb->addSelect($title . ' AS title')->andWhere(
            $qb
                ->expr()
                ->orX(
                    'EXISTS (SELECT search_title.id FROM ' .
                        CarouselTranslation::class .
                        ' search_title WHERE search_title.carousel = carousel AND search_title.locale = :locale AND ' .
                        $this->searchCondition('search_title.title') .
                        ')',
                    'EXISTS (SELECT search_caption.id FROM ' .
                        CarouselImageTranslation::class .
                        ' search_caption JOIN search_caption.carouselImage search_image' .
                        ' WHERE search_image.carousel = carousel AND search_caption.locale = :locale AND ' .
                        $this->searchCondition('search_caption.caption') .
                        ')',
                    $this->searchCondition('author.login'),
                ),
        );
        return $this->paginateSearch($qb, $term, 'carousel.updateAt', 'carousel.id', $page, $limit);
    }

    /**
     * Légendes de $locale des carrousels $ids, dans l'ordre des images
     * @param int[] $ids
     * @param string $locale
     * @return array<int, string[]> id du carrousel => légendes
     */
    public function findSearchTexts(array $ids, string $locale): array
    {
        if ($ids === []) {
            return [];
        }
        $rows = $this->getEntityManager()
            ->createQueryBuilder()
            ->select('IDENTITY(image.carousel) AS carouselId', 'translation.caption AS caption')
            ->from(CarouselImageTranslation::class, 'translation')
            ->join('translation.carouselImage', 'image')
            ->where('image.carousel IN (:ids)')
            ->andWhere('translation.locale = :locale')
            ->setParameter('ids', $ids)
            ->setParameter('locale', $locale)
            ->orderBy('image.renderOrder', 'ASC')
            ->getQuery()
            ->getArrayResult();

        $texts = [];
        foreach ($rows as $row) {
            $texts[(int) $row['carouselId']][] = (string) $row['caption'];
        }
        return $texts;
    }
}
