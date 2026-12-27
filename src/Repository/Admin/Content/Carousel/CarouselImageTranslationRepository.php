<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture des légendes des images de carrousel
 */

namespace App\Repository\Admin\Content\Carousel;

use App\Entity\Admin\Content\Carousel\CarouselImageTranslation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CarouselImageTranslation>
 */
class CarouselImageTranslationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CarouselImageTranslation::class);
    }
}
