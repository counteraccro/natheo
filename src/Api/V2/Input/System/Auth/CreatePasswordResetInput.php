<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Entrée de POST /password_resets
 */

namespace App\Api\V2\Input\System\Auth;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Validator\System\User\PasswordPolicy;
use Symfony\Component\Validator\Constraints as Assert;

final class CreatePasswordResetInput
{
    /**
     * Clé reçue dans le lien de l'email
     */
    #[ApiProperty(required: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public string $key = '';

    #[ApiProperty(required: true)]
    #[Assert\Length(max: 4096)]
    #[PasswordPolicy]
    public string $password = '';
}
