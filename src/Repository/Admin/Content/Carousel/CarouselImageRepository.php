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
            ->orderBy('image.renderOrder', 'ASC')
            ->addOrderBy('image.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Premières images des carrousels $carouselIds, avec leur média
     * @param int[] $carouselIds
     * @param int $limit nombre d'images par carrousel
     * @return CarouselImage[]
     */
    public function findFirstImages(array $carouselIds, int $limit): array
    {
        if ($carouselIds === []) {
            return [];
        }
        return $this->createQueryBuilder('image')
            ->addSelect('media')
            ->join('image.media', 'media')
            ->where('image.carousel IN (:ids)')
            ->andWhere('image.renderOrder <= :limit')
            ->setParameter('ids', $carouselIds)
            ->setParameter('limit', $limit)
            ->orderBy('image.renderOrder', 'ASC')
            ->addOrderBy('image.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
