<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Corps de POST /admin/menus
 */

namespace App\Api\V2\Input\Admin\Content\Menu;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Validator\Admin\Content\Menu\ValidMenuInput;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use Symfony\Component\Validator\Constraints as Assert;

#[ValidMenuInput]
final class CreateMenuInput
{
    #[ApiProperty(required: true)]
    public string $name = '';

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MenuPosition::class],
        ),
    ]
    #[Assert\Choice(callback: [MenuPosition::class, 'getSlugs'])]
    public string $position = '';

    /**
     * Type parmi ceux de la position
     */
    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MenuType::class],
        ),
    ]
    #[Assert\Choice(callback: [MenuType::class, 'getSlugs'])]
    public string $type = '';

    public bool $disabled = false;

    /**
     * Retire le défaut des autres menus de la position
     */
    public bool $defaultMenu = false;
}
