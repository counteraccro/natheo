<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Titre, slug et métas d'une page dans une langue, en écriture
 */

namespace App\Api\V2\Input\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;

final class PageTranslationInput
{
    #[ApiProperty(required: true)]
    public string $locale = '';

    #[ApiProperty(required: true)]
    public string $title = '';

    /**
     * Minuscules, chiffres et tirets
     */
    #[ApiProperty(required: true)]
    public string $slug = '';

    /**
     * Absentes, les métas restent inchangées
     */
    public ?PageMetasInput $metas = null;
}
