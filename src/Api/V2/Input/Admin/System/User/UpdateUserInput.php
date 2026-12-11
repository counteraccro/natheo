<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Données de modification d'un utilisateur, un champ absent restant inchangé
 */

namespace App\Api\V2\Input\Admin\System\User;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Input\Admin\StatusInputInterface;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Validator\Admin\System\User\ValidUserInput;
use App\Enum\Admin\System\User\Role;

#[ValidUserInput]
final class UpdateUserInput implements StatusInputInterface
{
    public ?string $email = null;

    /**
     * Vide, il reprend le début de l'adresse email
     */
    public ?string $login = null;

    public ?string $firstname = null;

    public ?string $lastname = null;

    #[ApiProperty(extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => Role::class])]
    public ?string $role = null;

    public ?bool $disabled = null;

    /**
     * @return bool|null
     */
    public function getDisabled(): ?bool
    {
        return $this->disabled;
    }

    /**
     * Vrai quand seul le statut est modifié
     * @return bool
     */
    public function isStatusOnly(): bool
    {
        return $this->disabled !== null &&
            $this->email === null &&
            $this->login === null &&
            $this->firstname === null &&
            $this->lastname === null &&
            $this->role === null;
    }
}
