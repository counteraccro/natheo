<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Token d'API dont la valeur est régénérée
 */

namespace App\Api\V2\Input\Admin\System\ApiToken;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Resource\Admin\System\ApiToken\AdminApiToken;
use Symfony\Component\Validator\Constraints as Assert;

final class CreateApiTokenRegenerationInput
{
    /**
     * Token par son IRI (/api/v2/admin/api_tokens/{id})
     */
    #[ApiProperty(required: true)]
    #[Assert\NotNull]
    public ?AdminApiToken $apiToken = null;
}
