<?php

declare(strict_types=1);
/**
 * Ressource API v2 d'administration : spécification OpenAPI complète, opérations d'administration comprises
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Resource\Admin\System\ApiDocumentation;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Provider\Admin\System\ApiDocumentation\AdminApiDocumentationProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

#[
    ApiResource(
        shortName: 'AdminApiDocumentation',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::API_DOC->value],
        operations: [
            new Get(
                name: 'admin_api_documentation_get',
                uriTemplate: '/admin/api_documentation',
                errors: [],
                openapi: new OpenApiOperation(
                    summary: 'La spécification OpenAPI complète de l\'API v2',
                    description: 'Opérations publiques et d\'administration, sans les opérations désactivées ' .
                        'depuis l\'écran des modules.',
                ),
                normalizationContext: [
                    'groups' => ['admin_api_documentation:read'],
                    AbstractObjectNormalizer::PRESERVE_EMPTY_OBJECTS => true,
                ],
                provider: AdminApiDocumentationProvider::class,
            ),
        ],
    ),
]
final class AdminApiDocumentation
{
    /**
     * Spécification OpenAPI, au format de GET /api/v2/docs.jsonopenapi
     */
    #[ApiProperty(required: true, identifier: false, schema: ['type' => 'object', 'additionalProperties' => true])]
    #[Groups(['admin_api_documentation:read'])]
    public array $spec = [];
}
