<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Contenu d'un bloc listing : catégorie des pages listées, pour l'API d'administration
 */

namespace App\Api\V2\Output\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Enum\Admin\Content\Page\PageCategory;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminPageListingBlock
{
    /**
     * @param string $category slug de PageCategory
     */
    public function __construct(
        #[
            Groups([AdminPageBlock::GROUP]),
            ApiProperty(
                required: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageCategory::class],
            ),
        ]
        public string $category,
    ) {}
}
