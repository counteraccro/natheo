<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Entrée API v2 : modification groupée des traductions d'un domaine dans une langue
 */

namespace App\Api\V2\Input\Admin\System\Translation;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Validator\Admin\System\Translation\ValidTranslationSetInput;

#[ValidTranslationSetInput]
final class UpdateTranslationSetInput
{
    /**
     * Valeurs modifiées, enregistrées toutes ou aucune
     * @var TranslationMessageInput[]
     */
    #[ApiProperty(required: true)]
    public array $messages = [];
}
