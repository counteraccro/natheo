<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Objet et texte Markdown d'un email dans une langue
 */

namespace App\Api\V2\Input\Admin\System\Mail;

use ApiPlatform\Metadata\ApiProperty;

final class MailTranslationInput
{
    #[ApiProperty(required: true)]
    public string $locale = '';

    #[ApiProperty(required: true)]
    public string $title = '';

    #[ApiProperty(required: true)]
    public string $content = '';
}
