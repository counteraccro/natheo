<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Corps de PATCH /admin/menus/{id}
 */

namespace App\Api\V2\Input\Admin\Content\Menu;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Input\Admin\StatusInputInterface;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Api\V2\Validator\Admin\Content\Menu\ValidMenuInput;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use Symfony\Component\Validator\Constraints as Assert;

#[ValidMenuInput]
final class UpdateMenuInput implements StatusInputInterface
{
    public ?string $name = null;

    #[ApiProperty(extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MenuPosition::class])]
    #[Assert\Choice(callback: [MenuPosition::class, 'getSlugs'])]
    public ?string $position = null;

    /**
     * Type parmi ceux de la position, envoyée ou actuelle
     */
    #[ApiProperty(extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MenuType::class])]
    #[Assert\Choice(callback: [MenuType::class, 'getSlugs'])]
    public ?string $type = null;

    public ?bool $disabled = null;

    /**
     * true retire le défaut des autres menus de la position, false laisse la position sans menu par défaut
     */
    public ?bool $defaultMenu = null;

    /**
     * Liste complète des pages qui affichent le menu, par leur IRI (/api/v2/admin/pages/{id}). Une page ajoutée
     * quitte l'autre menu de la même position
     * @var AdminPage[]|null
     */
    public ?array $pages = null;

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
            $this->name === null &&
            $this->position === null &&
            $this->type === null &&
            $this->defaultMenu === null &&
            $this->pages === null;
    }
}
