<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Données de réinitialisation du mot de passe d'un utilisateur
 */

namespace App\Api\V2\Input\Admin\System\User;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Resource\Admin\System\User\AdminUser;
use Symfony\Component\Validator\Constraints as Assert;

final class CreateUserPasswordResetInput
{
    /**
     * Compte concerné, par son IRI (/api/v2/admin/users/{id})
     */
    #[ApiProperty(required: true)]
    #[Assert\NotNull]
    public ?AdminUser $user = null;
}
