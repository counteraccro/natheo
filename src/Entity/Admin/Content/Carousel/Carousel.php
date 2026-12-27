<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Carrousel : liste ordonnée d'images de la médiathèque
 */

namespace App\Entity\Admin\Content\Carousel;

use App\Entity\Admin\System\User;
use App\Entity\Trait\TranslationByLocaleTrait;
use App\Enum\Admin\Content\Carousel\CarouselFormat;
use App\Enum\Installation\DoctrineStrategy;
use App\Repository\Admin\Content\Carousel\CarouselRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CarouselRepository::class)]
#[ORM\Table(name: 'carousel')]
#[ORM\HasLifecycleCallbacks]
class Carousel
{
    use TranslationByLocaleTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: DoctrineStrategy::CURRENT)]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $user = null;

    #[ORM\Column(length: 20, enumType: CarouselFormat::class)]
    private ?CarouselFormat $format = null;

    #[ORM\Column]
    private bool $disabled = false;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(name: 'update_at', type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $updateAt = null;

    #[
        ORM\OneToMany(
            targetEntity: CarouselTranslation::class,
            mappedBy: 'carousel',
            cascade: ['persist'],
            orphanRemoval: true,
        ),
    ]
    private Collection $carouselTranslations;

    #[
        ORM\OneToMany(
            targetEntity: CarouselImage::class,
            mappedBy: 'carousel',
            cascade: ['persist'],
            orphanRemoval: true,
        ),
    ]
    #[ORM\OrderBy(['renderOrder' => \SortDirection::Ascending])]
    private Collection $carouselImages;

    public function __construct()
    {
        $this->carouselTranslations = new ArrayCollection();
        $this->carouselImages = new ArrayCollection();
    }

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->createdAt ??= new \DateTimeImmutable();
        $this->updateAt ??= new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updateAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getFormat(): ?CarouselFormat
    {
        return $this->format;
    }

    public function setFormat(CarouselFormat $format): static
    {
        $this->format = $format;

        return $this;
    }

    public function isDisabled(): bool
    {
        return $this->disabled;
    }

    public function setDisabled(bool $disabled): static
    {
        $this->disabled = $disabled;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdateAt(): ?\DateTimeImmutable
    {
        return $this->updateAt;
    }

    public function setUpdateAt(\DateTimeImmutable $updateAt): static
    {
        $this->updateAt = $updateAt;

        return $this;
    }

    /**
     * @return Collection<int, CarouselTranslation>
     */
    public function getCarouselTranslations(): Collection
    {
        return $this->carouselTranslations;
    }

    public function addCarouselTranslation(CarouselTranslation $carouselTranslation): static
    {
        if (!$this->carouselTranslations->contains($carouselTranslation)) {
            $this->carouselTranslations->add($carouselTranslation);
            $carouselTranslation->setCarousel($this);
        }

        return $this;
    }

    public function removeCarouselTranslation(CarouselTranslation $carouselTranslation): static
    {
        $this->carouselTranslations->removeElement($carouselTranslation);

        return $this;
    }

    /**
     * @return Collection<int, CarouselImage>
     */
    public function getCarouselImages(): Collection
    {
        return $this->carouselImages;
    }

    public function addCarouselImage(CarouselImage $carouselImage): static
    {
        if (!$this->carouselImages->contains($carouselImage)) {
            $this->carouselImages->add($carouselImage);
            $carouselImage->setCarousel($this);
        }

        return $this;
    }

    public function removeCarouselImage(CarouselImage $carouselImage): static
    {
        $this->carouselImages->removeElement($carouselImage);

        return $this;
    }

    /**
     * Retourne la traduction de $locale, à défaut celle de $defaultLocale, à défaut la première disponible
     * @param string $locale
     * @param string|null $defaultLocale
     * @return CarouselTranslation|null
     */
    public function getCarouselTranslationByLocale(string $locale, ?string $defaultLocale = null): ?CarouselTranslation
    {
        return $this->findTranslationByLocale($this->getCarouselTranslations(), $locale, $defaultLocale);
    }
}
