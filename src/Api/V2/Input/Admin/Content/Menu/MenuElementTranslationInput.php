<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Libellé et lien externe d'un élément de menu dans une langue, envoyés à l'API
 */

namespace App\Api\V2\Input\Admin\Content\Menu;

use ApiPlatform\Metadata\ApiProperty;

final class MenuElementTranslationInput
{
    #[ApiProperty(required: true)]
    public string $locale = '';

    #[ApiProperty(required: true)]
    public string $label = '';

    /**
     * Lien externe de la langue, ignoré quand l'élément mène à une page ; « # » pour un titre de sous-menu
     */
    public ?string $url = null;
}
