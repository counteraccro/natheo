<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Données de création d'un carrousel
 */

namespace App\Api\V2\Input\Admin\Content\Carousel;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Input\Admin\Global\TitleTranslationInput;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Validator\Admin\Content\Carousel\ValidCarouselInput;
use App\Enum\Admin\Content\Carousel\CarouselFormat;

#[ValidCarouselInput]
final class CreateCarouselInput
{
    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => CarouselFormat::class],
        ),
    ]
    public string $format = '';

    public bool $disabled = false;

    /**
     * Titre de chaque langue du site
     * @var TitleTranslationInput[]
     */
    #[ApiProperty(required: true)]
    public array $translations = [];

    /**
     * Images dans l'ordre d'affichage
     * @var CarouselImageInput[]
     */
    public array $images = [];
}
