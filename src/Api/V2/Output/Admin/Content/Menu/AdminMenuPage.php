<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Page qui affiche un menu, pour l'API d'administration
 */

namespace App\Api\V2\Output\Admin\Content\Menu;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Enum\Admin\Content\Menu\MenuPageLock;
use App\Enum\Admin\Content\Page\PageStatus;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminMenuPage
{
    /**
     * Groupe de sérialisation à ajouter aux groupes de la ressource qui expose les pages du menu
     * @var string
     */
    public const string GROUP = 'admin:menu_page';

    /**
     * @param int $id
     * @param string $title titre dans la langue de contenu, à défaut dans la langue par défaut du site
     * @param string $status slug de PageStatus
     * @param bool $disabled
     * @param Permissions $permissions droits de l'utilisateur sur la page
     * @param string|null $menuLock slug de MenuPageLock, null quand l'utilisateur peut détacher la page
     */
    public function __construct(
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public int $id,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $title,
        #[
            Groups([self::GROUP]),
            ApiProperty(
                required: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageStatus::class],
            ),
        ]
        public string $status,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public bool $disabled,
        #[Groups([self::GROUP])] #[ApiProperty(required: true, genId: false)] public Permissions $permissions,
        #[
            Groups([self::GROUP]),
            ApiProperty(
                required: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MenuPageLock::class],
            ),
        ]
        public ?string $menuLock,
    ) {}
}
