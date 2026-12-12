<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Entrée de POST /password_reset_requests
 */

namespace App\Api\V2\Input\System\Auth;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Validator\SupportedLocale;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Component\Validator\Constraints as Assert;

final class CreatePasswordResetRequestInput
{
    #[ApiProperty(required: true)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    public string $email = '';

    /**
     * Langue de l'email, langue par défaut du site si absente
     */
    #[SupportedLocale(new TranslatableMessage('user.error.locale', domain: 'user'))]
    public ?string $locale = null;
}
