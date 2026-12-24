<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Données de modification d'un carrousel, un champ absent restant inchangé
 */

namespace App\Api\V2\Input\Admin\Content\Carousel;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Input\Admin\Global\TitleTranslationInput;
use App\Api\V2\Input\Admin\StatusInputInterface;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Validator\Admin\Content\Carousel\ValidCarouselInput;
use App\Enum\Admin\Content\Carousel\CarouselFormat;

#[ValidCarouselInput]
final class UpdateCarouselInput implements StatusInputInterface
{
    #[ApiProperty(extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => CarouselFormat::class])]
    public ?string $format = null;

    public ?bool $disabled = null;

    /**
     * Titres modifiés, une langue absente garde son titre
     * @var TitleTranslationInput[]|null
     */
    public ?array $translations = null;

    /**
     * Images dans l'ordre d'affichage, à la place des précédentes
     * @var CarouselImageInput[]|null
     */
    public ?array $images = null;

    /**
     * @return bool|null
     */
    public function getDisabled(): ?bool
    {
        return $this->disabled;
    }

    /**
     * Vrai quand seul le statut est modifié
     * @return bool
     */
    public function isStatusOnly(): bool
    {
        return $this->disabled !== null &&
            $this->format === null &&
            $this->translations === null &&
            $this->images === null;
    }
}
