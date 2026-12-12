<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Entrée de POST /admin/mail_tests et /admin/mail_previews
 */

namespace App\Api\V2\Input\Admin\System\Mail;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Resource\Admin\System\Mail\AdminMail;
use App\Api\V2\Validator\Admin\System\Mail\ValidMailInput;
use Symfony\Component\Validator\Constraints as Assert;

#[ValidMailInput]
final class CreateMailTestInput
{
    #[ApiProperty(required: true)]
    #[Assert\NotNull]
    public ?AdminMail $mail = null;

    #[ApiProperty(required: true)]
    public string $locale = '';

    /**
     * Objet non enregistré, l'objet enregistré si absent ou vide
     */
    public ?string $title = null;

    /**
     * Texte non enregistré, le texte enregistré si absent ou vide
     */
    public ?string $content = null;
}
