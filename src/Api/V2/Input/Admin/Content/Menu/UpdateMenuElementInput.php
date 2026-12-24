<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Corps de PATCH /admin/menu_elements/{id}, un champ absent restant inchangé
 */

namespace App\Api\V2\Input\Admin\Content\Menu;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Input\Admin\StatusInputInterface;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenuElement;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Api\V2\Validator\Admin\Content\Menu\ValidMenuElementInput;
use App\Enum\Admin\Content\Menu\MenuElementLink;
use App\Enum\Admin\Content\Menu\MenuLinkTarget;
use App\Enum\Admin\Content\Menu\MenuType;
use Symfony\Component\Validator\Constraints as Assert;

#[ValidMenuElementInput]
final class UpdateMenuElementInput implements StatusInputInterface
{
    /**
     * Masque l'élément sur le site, sans changer l'état de ses sous-éléments
     */
    public ?bool $disabled = null;

    /**
     * Destination : page, url ou none (aucun lien, titre de ses sous-éléments) ; déduite de page quand elle est
     * absente et page envoyée, inchangée sinon
     */
    #[ApiProperty(extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MenuElementLink::class])]
    #[Assert\Choice(callback: [MenuElementLink::class, 'getSlugs'])]
    public ?string $link = null;

    #[
        ApiProperty(
            extraProperties: [
                EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MenuLinkTarget::class,
                EnumSlugPropertyMetadataFactory::EXTRA_VALUES => true,
            ],
        ),
    ]
    #[Assert\Choice(callback: [MenuLinkTarget::class, 'getValues'])]
    public ?string $target = null;

    /**
     * Position parmi les éléments du même parent, à partir de 1 ; au-delà du dernier, placé en dernier
     */
    #[Assert\Positive]
    public ?int $position = null;

    /**
     * Libellés et liens modifiés, une langue absente reste inchangée
     * @var MenuElementTranslationInput[]|null
     */
    public ?array $translations = null;

    private ?AdminMenuElement $parent = null;

    private bool $parentSent = false;

    private ?AdminPage $page = null;

    private bool $pageSent = false;

    #[
        ApiProperty(
            extraProperties: [
                EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MenuType::class,
                EnumSlugPropertyMetadataFactory::EXTRA_CASES => 'getElementLayouts',
            ],
        ),
    ]
    #[Assert\Choice(callback: [MenuType::class, 'getElementLayoutSlugs'])]
    private ?string $layout = null;

    private bool $layoutSent = false;

    /**
     * Élément parent du même menu par son IRI, null pour le premier niveau
     * @return AdminMenuElement|null
     */
    public function getParent(): ?AdminMenuElement
    {
        return $this->parent;
    }

    /**
     * @param AdminMenuElement|null $parent
     * @return void
     */
    public function setParent(?AdminMenuElement $parent): void
    {
        $this->parent = $parent;
        $this->parentSent = true;
    }

    /**
     * Vrai quand parent est envoyé, même à null
     * @return bool
     */
    public function isParentSent(): bool
    {
        return $this->parentSent;
    }

    /**
     * Page liée par son IRI, ignorée quand link ne vaut pas page ; null sans link pour passer à un lien externe
     * @return AdminPage|null
     */
    public function getPage(): ?AdminPage
    {
        return $this->page;
    }

    /**
     * @param AdminPage|null $page
     * @return void
     */
    public function setPage(?AdminPage $page): void
    {
        $this->page = $page;
        $this->pageSent = true;
    }

    /**
     * Vrai quand page est envoyée, même à null
     * @return bool
     */
    public function isPageSent(): bool
    {
        return $this->pageSent;
    }

    /**
     * Mise en page du sous-menu (premier niveau d'un menu du haut de page), null pour celle du menu
     * @return string|null
     */
    public function getLayout(): ?string
    {
        return $this->layout;
    }

    /**
     * @param string|null $layout
     * @return void
     */
    public function setLayout(?string $layout): void
    {
        $this->layout = $layout;
        $this->layoutSent = true;
    }

    /**
     * Vrai quand layout est envoyé, même à null
     * @return bool
     */
    public function isLayoutSent(): bool
    {
        return $this->layoutSent;
    }

    /**
     * @return bool|null
     */
    public function getDisabled(): ?bool
    {
        return $this->disabled;
    }

    /**
     * Vrai quand seul le statut est modifié
     * @return bool
     */
    public function isStatusOnly(): bool
    {
        return $this->disabled !== null &&
            $this->target === null &&
            $this->position === null &&
            $this->translations === null &&
            $this->link === null &&
            !$this->parentSent &&
            !$this->pageSent &&
            !$this->layoutSent;
    }

    /**
     * Destination après l'écriture
     * @param MenuElementLink $previous destination avant la modification
     * @return MenuElementLink
     */
    public function resolveLink(MenuElementLink $previous): MenuElementLink
    {
        if ($this->link !== null) {
            return MenuElementLink::tryFromSlug($this->link) ?? $previous;
        }
        if ($this->pageSent) {
            return $this->page === null ? MenuElementLink::URL : MenuElementLink::PAGE;
        }
        return $previous;
    }
}
