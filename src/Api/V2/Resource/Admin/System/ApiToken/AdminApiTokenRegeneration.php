<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : régénération de la valeur d'un token d'API
 */

namespace App\Api\V2\Resource\Admin\System\ApiToken;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Input\Admin\System\ApiToken\CreateApiTokenRegenerationInput;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Processor\Admin\System\ApiToken\CreateAdminApiTokenRegenerationProcessor;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminApiTokenRegeneration',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::API_TOKEN->value],
        normalizationContext: ['groups' => ['admin_api_token_regeneration:read']],
        operations: [
            new Post(
                name: 'admin_api_token_regeneration_post',
                uriTemplate: '/admin/api_token_regenerations',
                errors: [NotFoundException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Régénère la valeur d\'un token d\'API',
                    description: 'L\'ancienne valeur cesse aussitôt de fonctionner, la dernière utilisation est ' .
                        'effacée. La nouvelle valeur est rendue en clair dans token, une seule fois.',
                ),
                input: CreateApiTokenRegenerationInput::class,
                processor: CreateAdminApiTokenRegenerationProcessor::class,
            ),
            new NotExposed(uriTemplate: '/admin/api_token_regenerations/{id}'),
        ],
    ),
]
final class AdminApiTokenRegeneration
{
    #[ApiProperty(identifier: true)]
    public int $id = 0;

    /**
     * Identifiant du token régénéré
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_api_token_regeneration:read'])]
    public int $apiToken = 0;

    /**
     * Nouvelle valeur en clair
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_api_token_regeneration:read'])]
    public string $token = '';
}
