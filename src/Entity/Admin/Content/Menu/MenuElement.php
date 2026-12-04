<?php

declare(strict_types=1);

namespace App\Entity\Admin\Content\Menu;

use App\Entity\Admin\Content\Page\Page;
use App\Entity\Trait\TranslationByLocaleTrait;
use App\Enum\Admin\Content\Menu\MenuElementLink;
use App\Enum\Admin\Content\Menu\MenuType;
use App\Enum\Installation\DoctrineStrategy;
use App\Repository\Admin\Content\Menu\MenuElementRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MenuElementRepository::class)]
#[ORM\Table(name: 'menu_element')]
class MenuElement
{
    use TranslationByLocaleTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: DoctrineStrategy::CURRENT)]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'menuElements')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Menu $menu = null;

    #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'children')]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?self $parent = null;

    /**
     * @var Collection<int, self>
     */
    #[ORM\OneToMany(mappedBy: 'parent', targetEntity: self::class, cascade: ['remove', 'persist'])]
    #[ORM\OrderBy(['renderOrder' => \SortDirection::Ascending])]
    private Collection $children;

    /**
     * @var Collection<int, MenuElementTranslation>
     */
    #[
        ORM\OneToMany(
            mappedBy: 'menuElement',
            targetEntity: MenuElementTranslation::class,
            cascade: ['persist'],
            orphanRemoval: true,
        ),
    ]
    private Collection $menuElementTranslations;

    #[ORM\ManyToOne(cascade: ['persist'], inversedBy: 'menuElements')]
    private ?Page $page = null;

    #[ORM\Column(name: 'render_order')]
    private ?int $renderOrder = null;

    #[ORM\Column(length: 100)]
    private ?string $linkTarget = null;

    #[ORM\Column]
    private ?bool $disabled = null;

    /**
     * Mise en page du sous-menu (valeur de MenuType), null pour celle du menu
     */
    #[ORM\Column(nullable: true)]
    private ?int $layout = null;

    public function __construct()
    {
        $this->menuElementTranslations = new ArrayCollection();
        $this->children = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMenu(): ?Menu
    {
        return $this->menu;
    }

    public function setMenu(?Menu $menu): static
    {
        $this->menu = $menu;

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
     * @return Collection<int, MenuElementTranslation>
     */
    public function getMenuElementTranslations(): Collection
    {
        return $this->menuElementTranslations;
    }

    public function addMenuElementTranslation(MenuElementTranslation $menuElementTranslation): static
    {
        if (!$this->menuElementTranslations->contains($menuElementTranslation)) {
            $this->menuElementTranslations->add($menuElementTranslation);
            $menuElementTranslation->setMenuElement($this);
        }

        return $this;
    }

    public function removeMenuElementTranslation(MenuElementTranslation $menuElementTranslation): static
    {
        if ($this->menuElementTranslations->removeElement($menuElementTranslation)) {
            // set the owning side to null (unless already changed)
            if ($menuElementTranslation->getMenuElement() === $this) {
                $menuElementTranslation->setMenuElement(null);
            }
        }

        return $this;
    }

    /**
     * Retourne la traduction de $locale, à défaut celle de $defaultLocale, à défaut la première disponible
     * @param string $locale
     * @param string|null $defaultLocale
     * @return MenuElementTranslation|null
     */
    public function getMenuElementTranslationByLocale(
        string $locale,
        ?string $defaultLocale = null,
    ): ?MenuElementTranslation {
        return $this->findTranslationByLocale($this->getMenuElementTranslations(), $locale, $defaultLocale);
    }

    public function getPage(): ?Page
    {
        return $this->page;
    }

    public function setPage(?Page $page): static
    {
        $this->page = $page;

        return $this;
    }

    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function setParent(?self $parent): static
    {
        $this->parent = $parent;

        return $this;
    }

    /**
     * @return Collection<int, self>
     */
    public function getChildren(): Collection
    {
        return $this->children;
    }

    public function addChild(self $child): static
    {
        if (!$this->children->contains($child)) {
            $this->children->add($child);
            $child->setParent($this);
        }

        return $this;
    }

    public function removeChild(self $child): static
    {
        if ($this->children->removeElement($child)) {
            // set the owning side to null (unless already changed)
            if ($child->getParent() === $this) {
                $child->setParent(null);
            }
        }

        return $this;
    }

    public function getRenderOrder(): ?int
    {
        return $this->renderOrder;
    }

    public function setRenderOrder(int $renderOrder): static
    {
        $this->renderOrder = $renderOrder;

        return $this;
    }

    public function getLayout(): ?int
    {
        return $this->layout;
    }

    public function setLayout(?int $layout): static
    {
        $this->layout = $layout;

        return $this;
    }

    /**
     * Mise en page du sous-menu appliquée : celle de l'élément s'il est au premier niveau d'un menu dont le type
     * admet un choix par élément, null sinon
     * @return MenuType|null
     */
    public function getAppliedLayout(): ?MenuType
    {
        $layouts = MenuType::getElementLayouts();
        $menuType = MenuType::tryFrom((int) $this->menu?->getType());
        if ($this->layout === null || $this->parent !== null || !in_array($menuType, $layouts, true)) {
            return null;
        }
        $layout = MenuType::tryFrom($this->layout);
        return in_array($layout, $layouts, true) ? $layout : null;
    }

    /**
     * Destination : la page liée, à défaut un lien externe dès qu'une langue en a un, sinon aucun lien
     * @return MenuElementLink
     */
    public function getLink(): MenuElementLink
    {
        if ($this->page !== null) {
            return MenuElementLink::PAGE;
        }
        foreach ($this->menuElementTranslations as $translation) {
            if (trim((string) $translation->getExternalLink()) !== '') {
                return MenuElementLink::URL;
            }
        }
        return MenuElementLink::NONE;
    }

    public function getLinkTarget(): ?string
    {
        return $this->linkTarget;
    }

    public function setLinkTarget(string $linkTarget): static
    {
        $this->linkTarget = $linkTarget;

        return $this;
    }
}
