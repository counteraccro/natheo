<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Texte d'un bloc dans une langue, en Markdown, en écriture
 */

namespace App\Api\V2\Input\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;

final class PageBlockTextInput
{
    #[ApiProperty(required: true)]
    public string $locale = '';

    #[ApiProperty(required: true)]
    public string $text = '';
}
