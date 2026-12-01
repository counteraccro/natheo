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
use App\Enum\Admin\Content\Menu\MenuLinkTarget;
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
     * Page liée par son IRI (/api/v2/admin/pages/{id}), lien externe de chaque langue si null
     */
    public ?AdminPage $page = null;

    #[Assert\Choice(callback: [MenuLinkTarget::class, 'getValues'])]
    public string $target = MenuLinkTarget::LINK_TARGET_SELF->value;

    public bool $disabled = false;

    /**
     * Libellé et lien de chaque langue du site
     * @var MenuElementTranslationInput[]
     */
    #[ApiProperty(required: true)]
    public array $translations = [];
}
