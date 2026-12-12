<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Entrée de PATCH /admin/mails/{id}
 */

namespace App\Api\V2\Input\Admin\System\Mail;

use App\Api\V2\Validator\Admin\System\Mail\ValidMailInput;

#[ValidMailInput]
final class UpdateMailInput
{
    /**
     * Langues modifiées, une langue absente reste inchangée
     * @var MailTranslationInput[]|null
     */
    public ?array $translations = null;
}
