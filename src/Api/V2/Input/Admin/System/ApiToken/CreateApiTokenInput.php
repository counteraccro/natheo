<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Données de création d'un token d'API
 */

namespace App\Api\V2\Input\Admin\System\ApiToken;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Validator\Admin\System\ApiToken\ValidApiTokenInput;
use App\Enum\Admin\System\ApiToken\ApiTokenRole;
use App\Enum\Admin\System\ApiToken\ApiTokenScope;

#[ValidApiTokenInput]
final class CreateApiTokenInput
{
    #[ApiProperty(required: true)]
    public string $name = '';

    public ?string $comment = null;

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => ApiTokenScope::class],
        ),
    ]
    public string $scope = '';

    /**
     * Rôle d'un token public, absent pour un token du back-office
     */
    #[ApiProperty(extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => ApiTokenRole::class])]
    public ?string $role = null;

    /**
     * Date d'expiration AAAA-MM-JJ, aujourd'hui ou plus tard ; absente ou vide, sans expiration
     */
    #[ApiProperty(openapiContext: ['type' => 'string', 'format' => 'date'])]
    public ?string $expiresAt = null;

    public bool $disabled = false;
}
