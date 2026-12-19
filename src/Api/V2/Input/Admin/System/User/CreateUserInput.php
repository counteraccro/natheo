<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Données de création d'un utilisateur
 */

namespace App\Api\V2\Input\Admin\System\User;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Validator\Admin\System\User\ValidUserInput;
use App\Enum\Admin\System\User\Role;

#[ValidUserInput]
final class CreateUserInput
{
    #[ApiProperty(required: true)]
    public string $email = '';

    /**
     * Vide, il reprend le début de l'adresse email
     */
    public ?string $login = null;

    public ?string $firstname = null;

    public ?string $lastname = null;

    #[ApiProperty(required: true, extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => Role::class])]
    public string $role = '';
}
