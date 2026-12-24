<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : contenu brut d'un fichier de log, pour son téléchargement
 */

namespace App\Api\V2\Resource\Admin\System\Log;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\OpenApi\Model\Response as OpenApiResponse;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Provider\Admin\System\Log\AdminLogFileContentProvider;
use App\Enum\Admin\Module\CoreModuleId;

#[
    ApiResource(
        shortName: 'AdminLogFileContent',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::LOG->value],
        operations: [
            new Get(
                name: 'admin_log_file_content_get',
                uriTemplate: '/admin/log_files/{id}/content',
                requirements: ['id' => '[A-Za-z0-9_-]+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(
                    responses: [
                        '200' => new OpenApiResponse(
                            description: 'Fichier de log, une ligne JSON par entrée',
                            content: new \ArrayObject([
                                'text/plain' => ['schema' => ['type' => 'string', 'format' => 'binary']],
                            ]),
                        ),
                    ],
                    summary: 'Télécharge un fichier de log',
                ),
                output: false,
                provider: AdminLogFileContentProvider::class,
            ),
        ],
    ),
]
final class AdminLogFileContent
{
    public string $id = '';
}
