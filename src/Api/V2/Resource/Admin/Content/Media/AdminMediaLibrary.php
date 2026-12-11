<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : totaux de la médiathèque
 */

namespace App\Api\V2\Resource\Admin\Content\Media;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Provider\Admin\Content\Media\AdminMediaLibraryProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminMediaLibrary',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::MEDIA->value],
        operations: [
            new Get(
                name: 'admin_media_library_get',
                uriTemplate: '/admin/media_library',
                errors: [],
                openapi: new OpenApiOperation(
                    summary: 'Les totaux de la médiathèque',
                    description: 'Médias hors corbeille et leur poids, éléments jetés eux-mêmes à la corbeille.',
                ),
                normalizationContext: ['groups' => ['admin_media_library:read']],
                provider: AdminMediaLibraryProvider::class,
            ),
        ],
    ),
]
final class AdminMediaLibrary
{
    /**
     * @param int $mediaCount médias hors corbeille, dossiers compris
     * @param int $size poids de ces médias, en octets
     * @param int $trashCount médias et dossiers jetés eux-mêmes
     */
    public function __construct(
        #[
            ApiProperty(required: true, identifier: false),
            Groups(['admin_media_library:read']),
        ]
        public int $mediaCount = 0,
        #[ApiProperty(required: true)] #[Groups(['admin_media_library:read'])] public int $size = 0,
        #[ApiProperty(required: true)] #[Groups(['admin_media_library:read'])] public int $trashCount = 0,
    ) {}
}
