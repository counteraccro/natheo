<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Page liée à un élément de menu, pour l'API d'administration
 */

namespace App\Api\V2\Output\Admin\Content\Menu;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Output\Admin\Content\Page\AdminPageTranslation;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageStatus;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminMenuElementPage
{
    /**
     * Groupe de sérialisation à ajouter aux groupes de la ressource qui expose la page liée
     * @var string
     */
    public const string GROUP = 'admin:menu_element_page';

    /**
     * @param int $id
     * @param string $title titre dans la langue de contenu, à défaut dans la langue par défaut du site
     * @param string $status slug de PageStatus
     * @param bool $disabled
     * @param string $category slug de PageCategory
     * @param AdminPageTranslation[] $translations titre et slug de chaque langue, pour l'aperçu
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
        #[
            Groups([self::GROUP]),
            ApiProperty(
                required: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageCategory::class],
            ),
        ]
        public string $category,
        #[Groups([self::GROUP])] #[ApiProperty(required: true, genId: false)] public array $translations,
    ) {}
}
