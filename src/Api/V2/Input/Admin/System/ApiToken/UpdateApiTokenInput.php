<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Données de modification d'un token d'API, un champ absent restant inchangé
 */

namespace App\Api\V2\Input\Admin\System\ApiToken;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Input\Admin\StatusInputInterface;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Validator\Admin\System\ApiToken\ValidApiTokenInput;
use App\Enum\Admin\System\ApiToken\ApiTokenRole;

#[ValidApiTokenInput]
final class UpdateApiTokenInput implements StatusInputInterface
{
    public ?string $name = null;

    public ?string $comment = null;

    /**
     * Rôle d'un token public
     */
    #[ApiProperty(extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => ApiTokenRole::class])]
    public ?string $role = null;

    /**
     * Date d'expiration AAAA-MM-JJ, aujourd'hui ou plus tard ; vide, l'expiration est retirée
     */
    #[ApiProperty(openapiContext: ['type' => 'string', 'format' => 'date'])]
    public ?string $expiresAt = null;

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
            $this->name === null &&
            $this->comment === null &&
            $this->role === null &&
            $this->expiresAt === null;
    }
}
