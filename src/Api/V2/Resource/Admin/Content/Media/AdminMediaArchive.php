<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : archive ZIP de médias et de dossiers
 */

namespace App\Api\V2\Resource\Admin\Content\Media;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\OpenApi\Model\Response as OpenApiResponse;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\PayloadTooLargeException;
use App\Api\V2\Input\Admin\Content\Media\CreateMediaArchiveInput;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Processor\Admin\Content\Media\CreateAdminMediaArchiveProcessor;
use App\Enum\Admin\Module\CoreModuleId;

#[
    ApiResource(
        shortName: 'AdminMediaArchive',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::MEDIA->value],
        operations: [
            new Post(
                name: 'admin_media_archive_post',
                uriTemplate: '/admin/media_archives',
                status: 200,
                errors: [ValidationException::class, PayloadTooLargeException::class],
                openapi: new OpenApiOperation(
                    responses: [
                        '200' => new OpenApiResponse(
                            description: 'Archive mediatheque-<date>.zip',
                            content: new \ArrayObject([
                                'application/zip' => ['schema' => ['type' => 'string', 'format' => 'binary']],
                            ]),
                        ),
                    ],
                    summary: 'Archive ZIP de médias et de dossiers',
                    description: 'Les dossiers gardent leur arborescence, la corbeille est exclue, un nom déjà ' .
                        'pris reçoit un suffixe. Refusé en 413 au-delà de 1 Go de fichiers.',
                ),
                input: CreateMediaArchiveInput::class,
                output: false,
                processor: CreateAdminMediaArchiveProcessor::class,
            ),
            new NotExposed(uriTemplate: '/admin/media_archives/{id}'),
        ],
    ),
]
final class AdminMediaArchive
{
    public int $id = 0;
}
