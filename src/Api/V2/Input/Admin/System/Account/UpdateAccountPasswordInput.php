<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Mot de passe actuel et nouveau mot de passe de l'utilisateur
 */

namespace App\Api\V2\Input\Admin\System\Account;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Validator\Admin\System\Account\ValidAccountInput;
use App\Api\V2\Validator\System\User\PasswordPolicy;

#[ValidAccountInput]
final class UpdateAccountPasswordInput
{
    #[ApiProperty(required: true)]
    public string $currentPassword = '';

    #[ApiProperty(required: true)]
    #[PasswordPolicy]
    public string $password = '';
}
