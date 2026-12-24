<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Image d'un carrousel en écriture
 */

namespace App\Api\V2\Input\Admin\Content\Carousel;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Resource\Admin\Content\Media\AdminMedia;

final class CarouselImageInput
{
    /**
     * Image de la médiathèque, par son IRI
     */
    #[ApiProperty(required: true)]
    public ?AdminMedia $media = null;

    /**
     * Légendes, une langue absente n'en ayant pas
     * @var CarouselCaptionInput[]
     */
    public array $translations = [];
}
