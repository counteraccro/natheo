<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Carrousel affiché par un bloc, titre dans la langue de contenu, pour l'API d'administration
 */

namespace App\Api\V2\Output\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Enum\Admin\Content\Carousel\CarouselFormat;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminPageCarousel
{
    /**
     * @param int $id
     * @param string $title
     * @param bool $disabled
     * @param string $format slug de CarouselFormat
     * @param int $imageCount
     * @param int $visibleImageCount images hors corbeille
     */
    public function __construct(
        #[Groups([AdminPageBlock::GROUP])] #[ApiProperty(required: true)] public int $id,
        #[Groups([AdminPageBlock::GROUP])] #[ApiProperty(required: true)] public string $title,
        #[Groups([AdminPageBlock::GROUP])] #[ApiProperty(required: true)] public bool $disabled,
        #[
            Groups([AdminPageBlock::GROUP]),
            ApiProperty(
                required: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => CarouselFormat::class],
            ),
        ]
        public string $format,
        #[Groups([AdminPageBlock::GROUP])] #[ApiProperty(required: true)] public int $imageCount,
        #[Groups([AdminPageBlock::GROUP])] #[ApiProperty(required: true)] public int $visibleImageCount,
    ) {}
}
