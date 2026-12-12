<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Entrée API v2 : nouvelle valeur d'une clé de traduction
 */

namespace App\Api\V2\Input\Admin\System\Translation;

use ApiPlatform\Metadata\ApiProperty;

final class TranslationMessageInput
{
    #[ApiProperty(required: true)]
    public string $key = '';

    #[ApiProperty(required: true)]
    public string $value = '';
}
