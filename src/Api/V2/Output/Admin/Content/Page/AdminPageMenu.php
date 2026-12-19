<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Menu affiché par une page, pour l'API d'administration
 */

namespace App\Api\V2\Output\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Enum\Admin\Content\Menu\MenuPosition;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminPageMenu
{
    /**
     * Groupe de sérialisation à ajouter aux groupes de la ressource qui expose les menus de la page
     * @var string
     */
    public const string GROUP = 'admin:page_menu';

    /**
     * @param int $id
     * @param string $name
     * @param string $position slug de MenuPosition
     */
    public function __construct(
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public int $id,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $name,
        #[
            Groups([self::GROUP]),
            ApiProperty(
                required: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MenuPosition::class],
            ),
        ]
        public string $position,
    ) {}
}
