<?php

declare(strict_types=1);

namespace App\Entity\Admin\Content\Faq;

use App\Entity\Admin\System\User;
use App\Entity\Trait\TranslationByLocaleTrait;
use App\Enum\Installation\DoctrineStrategy;
use App\Repository\Admin\Content\Faq\FaqRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\Criteria;
use Doctrine\Common\Collections\Order;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FaqRepository::class)]
#[ORM\Table(name: 'faq')]
#[ORM\HasLifecycleCallbacks]
class Faq
{
    use TranslationByLocaleTrait;

    public const string DEFAULT_ALIAS = 'faq';

    public const array ALLOWED_ORDER_FIELDS = ['id', 'createdAt', 'updateAt'];
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: DoctrineStrategy::CURRENT)]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'faqs')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $user = null;

    #[ORM\Column]
    private ?bool $disabled = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(name: 'update_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $updateAt = null;

    #[ORM\OneToMany(targetEntity: FaqTranslation::class, mappedBy: 'faq', cascade: ['persist'], orphanRemoval: true)]
    private Collection $faqTranslations;

    #[ORM\OneToMany(targetEntity: FaqCategory::class, mappedBy: 'faq', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['renderOrder' => \SortDirection::Ascending])]
    private Collection $faqCategories;

    public function __construct()
    {
        $this->faqTranslations = new ArrayCollection();
        $this->faqCategories = new ArrayCollection();
    }

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updateAt = new \DateTimeImmutable();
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

    public function isDisabled(): ?bool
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

    public function setUpdateAt(?\DateTimeImmutable $updateAt): static
    {
        $this->updateAt = $updateAt;

        return $this;
    }

    /**
     * @return Collection<int, FaqTranslation>
     */
    public function getFaqTranslations(): Collection
    {
        return $this->faqTranslations;
    }

    public function addFaqTranslation(FaqTranslation $faqTranslation): static
    {
        if (!$this->faqTranslations->contains($faqTranslation)) {
            $this->faqTranslations->add($faqTranslation);
            $faqTranslation->setFaq($this);
        }

        return $this;
    }

    public function removeFaqTranslation(FaqTranslation $faqTranslation): static
    {
        if ($this->faqTranslations->removeElement($faqTranslation)) {
            // set the owning side to null (unless already changed)
            if ($faqTranslation->getFaq() === $this) {
                $faqTranslation->setFaq(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, FaqCategory>
     */
    public function getFaqCategories(): Collection
    {
        return $this->faqCategories;
    }

    /**
     * @param Order $sort
     * @return Collection
     */
    public function getSortedFaqCategories(Order $sort = Order::Ascending): Collection
    {
        $criteria = Criteria::create()->orderBy(['renderOrder' => $sort]);

        return $this->faqCategories->matching($criteria);
    }

    public function addFaqCategory(FaqCategory $faqCategory): static
    {
        if (!$this->faqCategories->contains($faqCategory)) {
            $this->faqCategories->add($faqCategory);
            $faqCategory->setFaq($this);
        }

        return $this;
    }

    public function removeFaqCategory(FaqCategory $faqCategory): static
    {
        if ($this->faqCategories->removeElement($faqCategory)) {
            // set the owning side to null (unless already changed)
            if ($faqCategory->getFaq() === $this) {
                $faqCategory->setFaq(null);
            }
        }

        return $this;
    }

    /**
     * Retourne la traduction de $locale, à défaut celle de $defaultLocale, à défaut la première disponible
     * @param string $locale
     * @param string|null $defaultLocale
     * @return FaqTranslation|null
     */
    public function getFaqTranslationByLocale(string $locale, ?string $defaultLocale = null): ?FaqTranslation
    {
        return $this->findTranslationByLocale($this->getFaqTranslations(), $locale, $defaultLocale);
    }

    /**
     * Retourne la valeur MAX de render_order pour les catégories
     * @return int
     */
    public function getMaxRenderOrderCategory(): int
    {
        return $this->getFaqCategories()->count();
    }

    /**
     * Retourne l'ensemble des valeurs maxRender des Category et Question par catégorie pour la FAQ
     * @return array|array[]
     */
    public function getAllMaxRender(): array
    {
        $return = [
            'max_render_order_category' => $this->getMaxRenderOrderCategory(),
            'max_render_order_questions' => [],
        ];

        foreach ($this->getFaqCategories() as $category) {
            $return['max_render_order_questions'][] = [
                'id_cat' => $category->getId(),
                'max_render' => $category->getMaxRenderOrderQuestion(),
            ];
        }

        return $return;
    }
}
