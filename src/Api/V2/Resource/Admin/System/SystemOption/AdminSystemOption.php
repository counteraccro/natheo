<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : option système
 */

namespace App\Api\V2\Resource\Admin\System\SystemOption;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Exception\PreconditionFailedException;
use App\Api\V2\Input\Admin\System\SystemOption\UpdateSystemOptionInput;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Resource\Admin\Global\Option\AbstractAdminOption;
use App\Api\V2\State\Processor\Admin\System\SystemOption\UpdateAdminSystemOptionProcessor;
use App\Api\V2\State\Provider\Admin\System\SystemOption\AdminSystemOptionCollectionProvider;
use App\Api\V2\State\Provider\Admin\System\SystemOption\AdminSystemOptionProvider;
use App\Enum\Admin\Module\CoreModuleId;

#[
    ApiResource(
        shortName: 'AdminSystemOption',
        extraProperties: [
            OperationSecurityMetadataFactory::MODULE => CoreModuleId::OPTION_SYSTEM->value,
            OperationSecurityMetadataFactory::LOCKED => true,
        ],
        normalizationContext: ['groups' => AbstractAdminOption::GROUPS],
        operations: [
            new GetCollection(
                name: 'admin_system_option_get_collection',
                uriTemplate: '/admin/system_options',
                paginationEnabled: false,
                errors: [ForbiddenException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les options système',
                    description: 'Options que l\'utilisateur peut voir, dans l\'ordre des catégories puis de leur ' .
                        'position ; une option jamais modifiée a sa valeur par défaut. Les scripts du site, l\'API, ' .
                        'la suppression des données et le journal des modifications sont réservés au super ' .
                        'administrateur.',
                ),
                provider: AdminSystemOptionCollectionProvider::class,
            ),
            new Get(
                name: 'admin_system_option_get',
                uriTemplate: '/admin/system_options/{id}',
                requirements: ['id' => '[a-z0-9_]+'],
                errors: [ForbiddenException::class, NotFoundException::class],
                openapi: new OpenApiOperation(summary: 'Une option système'),
                provider: AdminSystemOptionProvider::class,
            ),
            new Patch(
                name: 'admin_system_option_patch',
                uriTemplate: '/admin/system_options/{id}',
                requirements: ['id' => '[a-z0-9_]+'],
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    PreconditionFailedException::class,
                    ValidationException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Modifie une option système',
                    description: 'Corps { "value": … } pour une option, { "translations": [{ "locale", "value" }] } ' .
                        'pour une option traduisible, dont seule la langue par défaut est obligatoire quand ' .
                        'l\'option l\'est. Une option en lecture seule n\'est pas modifiable.',
                ),
                input: UpdateSystemOptionInput::class,
                provider: AdminSystemOptionProvider::class,
                processor: UpdateAdminSystemOptionProcessor::class,
            ),
        ],
    ),
]
final class AdminSystemOption extends AbstractAdminOption {}
