<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Carrousel d'un bloc ou d'un texte dans l'API v2
 */

namespace App\Api\V2\Output\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Enum\Admin\Content\Carousel\CarouselFormat;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class CarouselContent
{
    /**
     * @param int $id
     * @param string $title
     * @param string $format slug de CarouselFormat
     * @param CarouselContentImage[] $images dans l'ordre d'affichage
     */
    public function __construct(
        #[Groups(['page_content:read'])] #[ApiProperty(required: true)] public int $id,
        #[Groups(['page_content:read'])] #[ApiProperty(required: true)] public string $title,
        #[
            Groups(['page_content:read']),
            ApiProperty(
                required: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => CarouselFormat::class],
            ),
        ]
        public string $format,
        #[Groups(['page_content:read'])] #[ApiProperty(genId: false, required: true)] public array $images,
    ) {}
}
