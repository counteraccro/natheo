<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : page, FAQ ou carrousel qui affiche un média
 */

namespace App\Api\V2\Resource\Admin\Content\Media;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Filter\Admin\IdentifierFilter;
use App\Api\V2\Metadata\AcceptLanguageParameter;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\LocaleParameter;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Provider\Admin\Content\Media\AdminMediaUsageProvider;
use App\Enum\Admin\Content\Media\MediaUsageType;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

// Adresse des éléments, sans lecture d'un usage seul
#[
    ApiResource(
        shortName: 'AdminMediaUsage',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::MEDIA->value],
        normalizationContext: ['groups' => ['admin_media_usage:list']],
        operations: [
            new GetCollection(
                name: 'admin_media_usage_get_collection',
                uriTemplate: '/admin/media_usages',
                paginationEnabled: false,
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les pages, FAQ et carrousels qui affichent un média',
                    description: 'En-tête, blocs texte et brouillon des pages, réponses des FAQ, images des carrousels ; titre dans la ' .
                        'langue de contenu.',
                ),
                provider: AdminMediaUsageProvider::class,
                parameters: [
                    'media' => new QueryParameter(
                        filter: IdentifierFilter::class,
                        property: 'id',
                        required: true,
                        description: 'Identifiant du média',
                    ),
                    new LocaleParameter(),
                    new AcceptLanguageParameter(),
                ],
            ),
            new NotExposed(uriTemplate: '/admin/media_usages/{type}/{id}'),
        ],
    ),
]
final class AdminMediaUsage
{
    /**
     * @param string $type endroit de l'usage
     * @param int $id identifiant de la page, de la FAQ ou du carrousel
     * @param string|null $title titre de la page, de la FAQ ou du carrousel
     */
    public function __construct(
        #[
            ApiProperty(
                required: true,
                identifier: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MediaUsageType::class],
            ),
        ]
        #[Groups(['admin_media_usage:list'])] public string $type = '',
        #[ApiProperty(required: true, identifier: true)] #[Groups(['admin_media_usage:list'])] public int $id = 0,
        #[ApiProperty(required: true)] #[Groups(['admin_media_usage:list'])] public ?string $title = null,
    ) {}
}
