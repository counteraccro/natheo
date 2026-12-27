<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Légende d'une image de carrousel dans une langue, absente quand elle est vide
 */

namespace App\Entity\Admin\Content\Carousel;

use App\Enum\Installation\DoctrineStrategy;
use App\Repository\Admin\Content\Carousel\CarouselImageTranslationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CarouselImageTranslationRepository::class)]
#[ORM\Table(name: 'carousel_image_translation')]
#[ORM\UniqueConstraint(name: 'UNIQ_CAROUSEL_IMAGE_TRANSLATION_LOCALE', columns: ['carousel_image_id', 'locale'])]
class CarouselImageTranslation
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: DoctrineStrategy::CURRENT)]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'carouselImageTranslations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?CarouselImage $carouselImage = null;

    #[ORM\Column(length: 10)]
    private ?string $locale = null;

    #[ORM\Column(length: 255)]
    private ?string $caption = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCarouselImage(): ?CarouselImage
    {
        return $this->carouselImage;
    }

    public function setCarouselImage(?CarouselImage $carouselImage): static
    {
        $this->carouselImage = $carouselImage;

        return $this;
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getCaption(): ?string
    {
        return $this->caption;
    }

    public function setCaption(string $caption): static
    {
        $this->caption = $caption;

        return $this;
    }
}
