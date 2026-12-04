<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Titre et texte alternatif d'un média dans une langue, envoyés à l'API
 */

namespace App\Api\V2\Input\Admin\Content\Media;

use ApiPlatform\Metadata\ApiProperty;

final class MediaTranslationInput
{
    #[ApiProperty(required: true)]
    public string $locale = '';

    /**
     * Titre, obligatoire dans la langue par défaut du site
     */
    public ?string $title = null;

    /**
     * Texte alternatif d'une image, vide pour une image décorative
     */
    public ?string $alt = null;
}
