<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture des images des carrousels
 */

namespace App\Repository\Admin\Content\Carousel;

use App\Entity\Admin\Content\Carousel\Carousel;
use App\Entity\Admin\Content\Carousel\CarouselImage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CarouselImage>
 */
class CarouselImageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CarouselImage::class);
    }

    /**
     * Images triées d'un carrousel, avec leur média, ses traductions et leurs légendes, chargées en deux requêtes
     * @param Carousel $carousel
     * @return CarouselImage[]
     */
    public function findWithMedia(Carousel $carousel): array
    {
        $this->createQueryBuilder('image')
            ->addSelect('caption')
            ->leftJoin('image.carouselImageTranslations', 'caption')
            ->where('image.carousel = :carousel')
            ->setParameter('carousel', $carousel)
            ->getQuery()
            ->getResult();

        return $this->createQueryBuilder('image')
            ->addSelect('media', 'media_translation')
            ->join('image.media', 'media')
            ->leftJoin('media.mediaTranslations', 'media_translation')
            ->where('image.carousel = :carousel')
            ->setParameter('carousel', $carousel)
            ->orderBy('image.renderOrder', \SortDirection::Ascending)
            ->addOrderBy('image.id', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * Images des carrousels $carouselIds hors corbeille, dans l'ordre d'affichage : texte alternatif de $locale, à
     * défaut de $defaultLocale, et légende de $locale
     * @param int[] $carouselIds
     * @param string $locale
     * @param string $defaultLocale
     * @return list<array{carouselId: int|string, path: string, hasMedium: bool, hasThumbnail: bool, width: ?int,
     *   height: ?int, alt: ?string, caption: ?string}>
     */
    public function findVisibleImages(array $carouselIds, string $locale, string $defaultLocale): array
    {
        $qb = $this->createVisibleQueryBuilder($carouselIds)
            ->select(
                'IDENTITY(image.carousel) AS carouselId',
                'media.path',
                'media.hasMedium',
                'media.hasThumbnail',
                'media.width',
                'media.height',
                'image_text.caption AS caption',
            )
            ->leftJoin('media.mediaTranslations', 'media_text', 'WITH', 'media_text.locale = :locale')
            ->leftJoin('image.carouselImageTranslations', 'image_text', 'WITH', 'image_text.locale = :locale')
            ->setParameter('locale', $locale)
            ->orderBy('image.renderOrder', \SortDirection::Ascending)
            ->addOrderBy('image.id', \SortDirection::Ascending);
        if ($locale === $defaultLocale) {
            $qb->addSelect('media_text.alt AS alt');
        } else {
            $qb->addSelect("COALESCE(NULLIF(media_text.alt, ''), default_text.alt) AS alt")
                ->leftJoin('media.mediaTranslations', 'default_text', 'WITH', 'default_text.locale = :default_locale')
                ->setParameter('default_locale', $defaultLocale);
        }
        return $qb->getQuery()->getArrayResult();
    }

    /**
     * Indique si un carrousel actif a une image hors corbeille
     * @param int $carouselId
     * @return bool
     */
    public function hasVisibleImage(int $carouselId): bool
    {
        return $this->createVisibleQueryBuilder([$carouselId])
            ->select('image.id')
            ->join('image.carousel', 'carousel')
            ->andWhere('carousel.disabled = false')
            ->setMaxResults(1)
            ->getQuery()
            ->getArrayResult() !== [];
    }

    /**
     * Images des carrousels $carouselIds dont le média n'est pas à la corbeille
     * @param int[] $carouselIds
     * @return QueryBuilder
     */
    private function createVisibleQueryBuilder(array $carouselIds): QueryBuilder
    {
        return $this->createQueryBuilder('image')
            ->join('image.media', 'media')
            ->where('image.carousel IN (:carousels)')
            ->andWhere('media.trashedAt IS NULL')
            ->setParameter('carousels', $carouselIds);
    }

    /**
     * Premières images hors corbeille des carrousels $carouselIds, avec leur média
     * @param int[] $carouselIds
     * @param int $limit nombre d'images par carrousel
     * @return CarouselImage[]
     */
    public function findFirstImages(array $carouselIds, int $limit): array
    {
        if ($carouselIds === []) {
            return [];
        }
        $previousCount = $this->createQueryBuilder('previous')
            ->select('COUNT(previous.id)')
            ->join('previous.media', 'previous_media')
            ->where('previous.carousel = image.carousel')
            ->andWhere('previous.renderOrder < image.renderOrder')
            ->andWhere('previous_media.trashedAt IS NULL')
            ->getDQL();
        return $this->createVisibleQueryBuilder($carouselIds)
            ->addSelect('media')
            ->andWhere('(' . $previousCount . ') < :limit')
            ->setParameter('limit', $limit)
            ->orderBy('image.renderOrder', \SortDirection::Ascending)
            ->addOrderBy('image.id', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }
}
