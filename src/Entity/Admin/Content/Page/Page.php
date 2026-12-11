<?php

declare(strict_types=1);

namespace App\Entity\Admin\Content\Page;

use App\Entity\Admin\Content\Comment\Comment;
use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Menu\MenuElement;
use App\Entity\Admin\Content\Tag\Tag;
use App\Entity\Admin\System\User;
use App\Entity\Trait\TranslationByLocaleTrait;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Installation\DoctrineStrategy;
use App\Repository\Admin\Content\Page\PageRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\JoinTable;

#[ORM\Entity(repositoryClass: PageRepository::class)]
#[ORM\Table(name: 'page')]
#[ORM\HasLifecycleCallbacks]
class Page
{
    use TranslationByLocaleTrait;

    public const string DEFAULT_ALIAS = 'page';

    public const array ALLOWED_ORDER_FIELDS = ['id', 'page_translation.titre', 'status', 'updateAt'];

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: DoctrineStrategy::CURRENT)]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'pages')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $user = null;

    #[ORM\Column]
    private ?int $render = null;

    #[ORM\Column]
    private ?int $status = null;

    #[ORM\Column]
    private ?bool $disabled = false;

    #[ORM\Column]
    private ?int $category = null;

    #[ORM\Column]
    private ?bool $landingPage = null;

    #[ORM\Column]
    private ?bool $isOpenComment = null;

    #[ORM\Column]
    private ?int $ruleComment = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(name: 'update_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $updateAt = null;

    #[ORM\OneToMany(targetEntity: PageTranslation::class, mappedBy: 'page', cascade: ['persist'], orphanRemoval: true)]
    private Collection $pageTranslations;

    #[ORM\OneToMany(targetEntity: PageContent::class, mappedBy: 'page', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['renderBlock' => \SortDirection::Ascending])]
    private Collection $pageContents;

    #[ORM\ManyToMany(targetEntity: Tag::class, inversedBy: 'pages')]
    #[JoinTable(name: 'page_tag')]
    private Collection $tags;

    #[ORM\OneToMany(targetEntity: PageStatistique::class, mappedBy: 'page', cascade: ['persist'], orphanRemoval: true)]
    private Collection $pageStatistiques;

    /**
     * @var Collection<int, MenuElement>
     */
    #[ORM\OneToMany(targetEntity: MenuElement::class, mappedBy: 'page', cascade: ['remove'], orphanRemoval: true)]
    private Collection $menuElements;

    /**
     * @var Collection<int, Menu>
     */
    #[ORM\ManyToMany(targetEntity: Menu::class, inversedBy: 'pages', cascade: ['persist'])]
    #[JoinTable(name: 'page_menu')]
    private Collection $menus;

    /**
     * @var Collection<int, Comment>
     */
    #[ORM\OneToMany(targetEntity: Comment::class, mappedBy: 'page', orphanRemoval: true)]
    private Collection $comments;

    /**
     * @var Collection<int, PageMeta>
     */
    #[
        ORM\OneToMany(
            targetEntity: PageMeta::class,
            mappedBy: 'page',
            cascade: ['persist', 'remove'],
            orphanRemoval: true,
        ),
    ]
    private Collection $pageMetas;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $headerImg = null;

    /**
     * Valeur de PageValidationStatus
     */
    #[ORM\Column(name: 'validation_status', type: Types::SMALLINT, options: ['default' => 0])]
    private int $validationStatus = 0;

    /**
     * Auteur de la dernière soumission à validation
     */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'validation_user_id', nullable: true, onDelete: 'SET NULL')]
    private ?User $validationUser = null;

    #[ORM\Column(name: 'validation_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $validationAt = null;

    /**
     * Motif du dernier refus
     */
    #[ORM\Column(name: 'validation_comment', type: Types::TEXT, nullable: true)]
    private ?string $validationComment = null;

    public function __construct()
    {
        $this->pageTranslations = new ArrayCollection();
        $this->pageContents = new ArrayCollection();
        $this->tags = new ArrayCollection();
        $this->pageStatistiques = new ArrayCollection();
        $this->menuElements = new ArrayCollection();
        $this->menus = new ArrayCollection();
        $this->comments = new ArrayCollection();
        $this->pageMetas = new ArrayCollection();
    }

    /**
     * Copie de travail jamais enregistrée : traductions, blocs et métas sont dupliqués, les autres collections
     * sont détachées de celles de la page d'origine
     */
    public function __clone()
    {
        $translations = $this->pageTranslations;
        $this->pageTranslations = new ArrayCollection();
        foreach ($translations as $translation) {
            $copy = clone $translation;
            $copy->setPage($this);
            $this->pageTranslations->add($copy);
        }

        $contents = $this->pageContents;
        $this->pageContents = new ArrayCollection();
        foreach ($contents as $content) {
            $copy = clone $content;
            $copy->setPage($this);
            $this->pageContents->add($copy);
        }

        $metas = $this->pageMetas;
        $this->pageMetas = new ArrayCollection();
        foreach ($metas as $meta) {
            $copy = clone $meta;
            $copy->setPage($this);
            $this->pageMetas->add($copy);
        }

        $this->tags = new ArrayCollection($this->tags->toArray());
        $this->menus = new ArrayCollection($this->menus->toArray());
        $this->pageStatistiques = new ArrayCollection($this->pageStatistiques->toArray());
        $this->menuElements = new ArrayCollection($this->menuElements->toArray());
        $this->comments = new ArrayCollection($this->comments->toArray());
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

    public function getRender(): ?int
    {
        return $this->render;
    }

    public function setRender(int $render): static
    {
        $this->render = $render;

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

    public function getStatus(): ?int
    {
        return $this->status;
    }

    public function setStatus(int $status): static
    {
        $this->status = $status;

        return $this;
    }

    /**
     * @return Collection<int, PageTranslation>
     */
    public function getPageTranslations(): Collection
    {
        return $this->pageTranslations;
    }

    public function addPageTranslation(PageTranslation $pageTranslation): static
    {
        if (!$this->pageTranslations->contains($pageTranslation)) {
            $this->pageTranslations->add($pageTranslation);
            $pageTranslation->setPage($this);
        }

        return $this;
    }

    public function removePageTranslation(PageTranslation $pageTranslation): static
    {
        if ($this->pageTranslations->removeElement($pageTranslation)) {
            // set the owning side to null (unless already changed)
            if ($pageTranslation->getPage() === $this) {
                $pageTranslation->setPage(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, PageContent>
     */
    public function getPageContents(): Collection
    {
        return $this->pageContents;
    }

    public function addPageContent(PageContent $pageContent): static
    {
        if (!$this->pageContents->contains($pageContent)) {
            $this->pageContents->add($pageContent);
            $pageContent->setPage($this);
        }

        return $this;
    }

    public function removePageContent(PageContent $pageContent): static
    {
        if ($this->pageContents->removeElement($pageContent)) {
            // set the owning side to null (unless already changed)
            if ($pageContent->getPage() === $this) {
                $pageContent->setPage(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Tag>
     */
    public function getTags(): Collection
    {
        return $this->tags;
    }

    public function addTag(Tag $tag): static
    {
        if (!$this->tags->contains($tag)) {
            $this->tags->add($tag);
        }

        return $this;
    }

    public function removeTag(Tag $tag): static
    {
        $this->tags->removeElement($tag);

        return $this;
    }

    /**
     * @return Collection<int, PageStatistique>
     */
    public function getPageStatistiques(): Collection
    {
        return $this->pageStatistiques;
    }

    public function addPageStatistique(PageStatistique $pageStatistique): static
    {
        if (!$this->pageStatistiques->contains($pageStatistique)) {
            $this->pageStatistiques->add($pageStatistique);
            $pageStatistique->setPage($this);
        }

        return $this;
    }

    public function removePageStatistique(PageStatistique $pageStatistique): static
    {
        if ($this->pageStatistiques->removeElement($pageStatistique)) {
            // set the owning side to null (unless already changed)
            if ($pageStatistique->getPage() === $this) {
                $pageStatistique->setPage(null);
            }
        }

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

    /**
     * Indique si la page est publiée et active
     * @return bool
     */
    public function isPublished(): bool
    {
        return !$this->disabled && $this->status === PageStatus::PUBLISH->value;
    }

    /**
     * Retourne la traduction de $locale, à défaut celle de $defaultLocale, à défaut la première disponible
     * @param string $locale
     * @param string|null $defaultLocale
     * @return PageTranslation|null
     */
    public function getPageTranslationByLocale(string $locale, ?string $defaultLocale = null): ?PageTranslation
    {
        return $this->findTranslationByLocale($this->getPageTranslations(), $locale, $defaultLocale);
    }

    /**
     * @param string $key
     * @return PageStatistique|null null si la statistique n'existe pas
     */
    public function getPageStatistiqueByKey(string $key): ?PageStatistique
    {
        $pageStatistique = $this->getPageStatistiques()
            ->filter(function (PageStatistique $pageStatistique) use ($key) {
                return $pageStatistique->getKey() === $key;
            })
            ->first();
        return $pageStatistique === false ? null : $pageStatistique;
    }

    /**
     * @return Collection<int, MenuElement>
     */
    public function getMenuElements(): Collection
    {
        return $this->menuElements;
    }

    public function addMenuElement(MenuElement $menuElement): static
    {
        if (!$this->menuElements->contains($menuElement)) {
            $this->menuElements->add($menuElement);
            $menuElement->setPage($this);
        }

        return $this;
    }

    public function removeMenuElement(MenuElement $menuElement): static
    {
        if ($this->menuElements->removeElement($menuElement)) {
            // set the owning side to null (unless already changed)
            if ($menuElement->getPage() === $this) {
                $menuElement->setPage(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Menu>
     */
    public function getMenus(): Collection
    {
        return $this->menus;
    }

    public function addMenu(Menu $menu): static
    {
        if (!$this->menus->contains($menu)) {
            $this->menus->add($menu);
            $menu->addPage($this);
        }

        return $this;
    }

    public function removeMenu(Menu $menu): static
    {
        if ($this->menus->removeElement($menu)) {
            $menu->removePage($this);
        }

        return $this;
    }

    public function getCategory(): ?int
    {
        return $this->category;
    }

    public function setCategory(int $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function isLandingPage(): ?bool
    {
        return $this->landingPage;
    }

    public function setLandingPage(bool $landingPage): static
    {
        $this->landingPage = $landingPage;

        return $this;
    }

    /**
     * @return Collection<int, Comment>
     */
    public function getComments(): Collection
    {
        return $this->comments;
    }

    public function addComment(Comment $comment): static
    {
        if (!$this->comments->contains($comment)) {
            $this->comments->add($comment);
            $comment->setPage($this);
        }

        return $this;
    }

    public function removeComment(Comment $comment): static
    {
        if ($this->comments->removeElement($comment)) {
            // set the owning side to null (unless already changed)
            if ($comment->getPage() === $this) {
                $comment->setPage(null);
            }
        }

        return $this;
    }

    public function isOpenComment(): ?bool
    {
        return $this->isOpenComment;
    }

    public function setIsOpenComment(bool $isOpenComment): static
    {
        $this->isOpenComment = $isOpenComment;

        return $this;
    }

    public function getRuleComment(): ?int
    {
        return $this->ruleComment;
    }

    public function setRuleComment(int $ruleComment): static
    {
        $this->ruleComment = $ruleComment;

        return $this;
    }

    /**
     * @return Collection<int, PageMeta>
     */
    public function getPageMetas(): Collection
    {
        return $this->pageMetas;
    }

    public function addPageMeta(PageMeta $pageMeta): static
    {
        if (!$this->pageMetas->contains($pageMeta)) {
            $this->pageMetas->add($pageMeta);
            $pageMeta->setPage($this);
        }

        return $this;
    }

    public function removePageMeta(PageMeta $pageMeta): static
    {
        if ($this->pageMetas->removeElement($pageMeta)) {
            // set the owning side to null (unless already changed)
            if ($pageMeta->getPage() === $this) {
                $pageMeta->setPage(null);
            }
        }

        return $this;
    }

    public function getHeaderImg(): ?string
    {
        return $this->headerImg;
    }

    public function setHeaderImg(?string $headerImg): static
    {
        $this->headerImg = $headerImg;

        return $this;
    }

    public function getValidationStatus(): int
    {
        return $this->validationStatus;
    }

    public function setValidationStatus(int $validationStatus): static
    {
        $this->validationStatus = $validationStatus;

        return $this;
    }

    public function getValidationUser(): ?User
    {
        return $this->validationUser;
    }

    public function setValidationUser(?User $validationUser): static
    {
        $this->validationUser = $validationUser;

        return $this;
    }

    public function getValidationAt(): ?\DateTimeImmutable
    {
        return $this->validationAt;
    }

    public function setValidationAt(?\DateTimeImmutable $validationAt): static
    {
        $this->validationAt = $validationAt;

        return $this;
    }

    public function getValidationComment(): ?string
    {
        return $this->validationComment;
    }

    public function setValidationComment(?string $validationComment): static
    {
        $this->validationComment = $validationComment;

        return $this;
    }
}
