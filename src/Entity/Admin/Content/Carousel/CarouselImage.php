<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Image d'un carrousel, un média y figurant une seule fois
 */

namespace App\Entity\Admin\Content\Carousel;

use App\Entity\Admin\Content\Media\Media;
use App\Enum\Installation\DoctrineStrategy;
use App\Repository\Admin\Content\Carousel\CarouselImageRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CarouselImageRepository::class)]
#[ORM\Table(name: 'carousel_image')]
#[ORM\UniqueConstraint(name: 'UNIQ_CAROUSEL_IMAGE_MEDIA', columns: ['carousel_id', 'media_id'])]
class CarouselImage
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: DoctrineStrategy::CURRENT)]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'carouselImages')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Carousel $carousel = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Media $media = null;

    /**
     * Position dans le carrousel, à partir de 1
     */
    #[ORM\Column(name: 'render_order')]
    private int $renderOrder = 1;

    #[
        ORM\OneToMany(
            targetEntity: CarouselImageTranslation::class,
            mappedBy: 'carouselImage',
            cascade: ['persist'],
            orphanRemoval: true,
        ),
    ]
    private Collection $carouselImageTranslations;

    public function __construct()
    {
        $this->carouselImageTranslations = new ArrayCollection();
    }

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

    public function getMedia(): ?Media
    {
        return $this->media;
    }

    public function setMedia(Media $media): static
    {
        $this->media = $media;

        return $this;
    }

    public function getRenderOrder(): int
    {
        return $this->renderOrder;
    }

    public function setRenderOrder(int $renderOrder): static
    {
        $this->renderOrder = $renderOrder;

        return $this;
    }

    /**
     * @return Collection<int, CarouselImageTranslation>
     */
    public function getCarouselImageTranslations(): Collection
    {
        return $this->carouselImageTranslations;
    }

    public function addCarouselImageTranslation(CarouselImageTranslation $carouselImageTranslation): static
    {
        if (!$this->carouselImageTranslations->contains($carouselImageTranslation)) {
            $this->carouselImageTranslations->add($carouselImageTranslation);
            $carouselImageTranslation->setCarouselImage($this);
        }

        return $this;
    }

    public function removeCarouselImageTranslation(CarouselImageTranslation $carouselImageTranslation): static
    {
        $this->carouselImageTranslations->removeElement($carouselImageTranslation);

        return $this;
    }
}
