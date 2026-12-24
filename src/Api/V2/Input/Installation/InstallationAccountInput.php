<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Compte fondateur du site à installer
 */

namespace App\Api\V2\Input\Installation;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Validator\System\User\PasswordPolicy;
use Symfony\Component\Validator\Constraints as Assert;

final class InstallationAccountInput
{
    #[ApiProperty(required: true)]
    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 100)]
    public string $login = '';

    #[ApiProperty(required: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 180)]
    #[Assert\Email]
    public string $email = '';

    #[ApiProperty(required: true)]
    #[Assert\Length(max: 4096)]
    #[PasswordPolicy]
    public string $password = '';
}
