<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Corps de POST /admin/menu_elements, élément ajouté en dernière position de son parent
 */

namespace App\Api\V2\Input\Admin\Content\Menu;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenu;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenuElement;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Api\V2\Validator\Admin\Content\Menu\ValidMenuElementInput;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Enum\Admin\Content\Menu\MenuElementLink;
use App\Enum\Admin\Content\Menu\MenuLinkTarget;
use App\Enum\Admin\Content\Menu\MenuType;
use Symfony\Component\Validator\Constraints as Assert;

#[ValidMenuElementInput]
final class CreateMenuElementInput
{
    /**
     * Menu de l'élément, par son IRI (/api/v2/admin/menus/{id})
     */
    #[ApiProperty(required: true)]
    #[Assert\NotNull]
    public ?AdminMenu $menu = null;

    /**
     * Élément parent du même menu, par son IRI, premier niveau si null
     */
    public ?AdminMenuElement $parent = null;

    /**
     * Page liée par son IRI (/api/v2/admin/pages/{id}), exigée quand link vaut page et ignorée sinon
     */
    public ?AdminPage $page = null;

    /**
     * Destination : page, url ou none (aucun lien, titre de ses sous-éléments) ; page si une page est envoyée,
     * url sinon, quand absente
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
    public string $target = MenuLinkTarget::LINK_TARGET_SELF->value;

    public bool $disabled = false;

    /**
     * Mise en page du sous-menu, pour un élément de premier niveau d'un menu du haut de page ; null pour celle du
     * menu
     */
    #[
        ApiProperty(
            extraProperties: [
                EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MenuType::class,
                EnumSlugPropertyMetadataFactory::EXTRA_CASES => 'getElementLayouts',
            ],
        ),
    ]
    #[Assert\Choice(callback: [MenuType::class, 'getElementLayoutSlugs'])]
    public ?string $layout = null;

    /**
     * Libellé et lien de chaque langue du site
     * @var MenuElementTranslationInput[]
     */
    #[ApiProperty(required: true)]
    public array $translations = [];

    /**
     * Destination de l'élément créé
     * @return MenuElementLink
     */
    public function resolveLink(): MenuElementLink
    {
        return MenuElementLink::tryFromSlug($this->link) ??
            ($this->page === null ? MenuElementLink::URL : MenuElementLink::PAGE);
    }
}
