<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : nouvelle couverture d'une vidéo
 */

namespace App\Api\V2\Resource\Admin\Content\Media;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\ConflictException;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Input\Admin\Content\Media\CreateMediaPosterInput;
use App\Api\V2\Metadata\AcceptLanguageParameter;
use App\Api\V2\Metadata\LocaleParameter;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Content\Media\AdminMediaFolderPathItem;
use App\Api\V2\Output\Admin\Content\Media\AdminMediaTranslation;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Serializer\MultipartDecoder;
use App\Api\V2\State\Processor\Admin\Content\Media\CreateAdminMediaPosterProcessor;
use App\Enum\Admin\Module\CoreModuleId;

#[
    ApiResource(
        shortName: 'AdminMediaPoster',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::MEDIA->value],
        operations: [
            new Post(
                name: 'admin_media_poster_post',
                uriTemplate: '/admin/media_posters',
                status: 200,
                inputFormats: [MultipartDecoder::FORMAT => ['multipart/form-data']],
                errors: [
                    ValidationException::class,
                    ForbiddenException::class,
                    NotFoundException::class,
                    ConflictException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Remplace la couverture d\'une vidéo',
                    description: 'Formulaire multipart/form-data : media (IRI de la vidéo) et cover (image JPEG, ' .
                        'PNG ou WebP, réencodée en WebP). Répond avec la vidéo.',
                ),
                normalizationContext: [
                    'groups' => [
                        'admin_media:read',
                        Permissions::GROUP,
                        AdminAuthor::GROUP,
                        AdminMediaTranslation::GROUP,
                        AdminMediaFolderPathItem::GROUP,
                    ],
                ],
                input: CreateMediaPosterInput::class,
                output: AdminMedia::class,
                processor: CreateAdminMediaPosterProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new NotExposed(uriTemplate: '/admin/media_posters/{id}'),
        ],
    ),
]
final class AdminMediaPoster
{
    public int $id = 0;
}
