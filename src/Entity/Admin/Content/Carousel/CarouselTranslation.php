<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Titre d'un carrousel dans une langue
 */

namespace App\Entity\Admin\Content\Carousel;

use App\Enum\Installation\DoctrineStrategy;
use App\Repository\Admin\Content\Carousel\CarouselTranslationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CarouselTranslationRepository::class)]
#[ORM\Table(name: 'carousel_translation')]
#[ORM\UniqueConstraint(name: 'UNIQ_CAROUSEL_TRANSLATION_LOCALE', columns: ['carousel_id', 'locale'])]
class CarouselTranslation
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: DoctrineStrategy::CURRENT)]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'carouselTranslations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Carousel $carousel = null;

    #[ORM\Column(length: 10)]
    private ?string $locale = null;

    #[ORM\Column(length: 255)]
    private ?string $title = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCarousel(): ?Carousel
    {
        return $this->carousel;
    }

    public function setCarousel(?Carousel $carousel): static
    {
        $this->carousel = $carousel;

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

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }
}
