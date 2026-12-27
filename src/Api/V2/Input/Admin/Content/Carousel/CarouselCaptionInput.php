<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Légende d'une image dans une langue, vide pour ne rien afficher
 */

namespace App\Api\V2\Input\Admin\Content\Carousel;

use ApiPlatform\Metadata\ApiProperty;

final class CarouselCaptionInput
{
    #[ApiProperty(required: true)]
    public string $locale = '';

    #[ApiProperty(required: true)]
    public ?string $caption = null;
}
