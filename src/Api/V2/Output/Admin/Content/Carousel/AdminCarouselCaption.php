<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Légende d'une image de carrousel dans une langue du site
 */

namespace App\Api\V2\Output\Admin\Content\Carousel;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminCarouselCaption
{
    /**
     * @param string $locale
     * @param string|null $caption null sans légende dans cette langue
     */
    public function __construct(
        #[Groups([AdminCarouselImage::GROUP])] #[ApiProperty(required: true)] public string $locale,
        #[Groups([AdminCarouselImage::GROUP])] #[ApiProperty(required: true)] public ?string $caption,
    ) {}
}
