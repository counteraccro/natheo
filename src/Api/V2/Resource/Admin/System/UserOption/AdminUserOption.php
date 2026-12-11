<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : option de l'utilisateur de la session
 */

namespace App\Api\V2\Resource\Admin\System\UserOption;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Exception\PreconditionFailedException;
use App\Api\V2\Input\Admin\System\UserOption\UpdateUserOptionInput;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Resource\Admin\Global\Option\AbstractAdminOption;
use App\Api\V2\State\Processor\Admin\System\UserOption\UpdateAdminUserOptionProcessor;
use App\Api\V2\State\Provider\Admin\System\UserOption\AdminUserOptionCollectionProvider;
use App\Api\V2\State\Provider\Admin\System\UserOption\AdminUserOptionProvider;
use App\Enum\Admin\Module\CoreModuleId;

#[
    ApiResource(
        shortName: 'AdminUserOption',
        extraProperties: [
            OperationSecurityMetadataFactory::MODULE => CoreModuleId::MY_ACCOUNT->value,
            OperationSecurityMetadataFactory::LOCKED => true,
        ],
        normalizationContext: ['groups' => AbstractAdminOption::GROUPS],
        operations: [
            new GetCollection(
                name: 'admin_user_option_get_collection',
                uriTemplate: '/admin/user_options',
                paginationEnabled: false,
                errors: [ForbiddenException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les options de l\'utilisateur',
                    description: 'Options de l\'utilisateur de la session, dans l\'ordre des catégories ; ' .
                        'une option jamais modifiée a sa valeur par défaut.',
                ),
                provider: AdminUserOptionCollectionProvider::class,
            ),
            new Get(
                name: 'admin_user_option_get',
                uriTemplate: '/admin/user_options/{id}',
                requirements: ['id' => '[a-z0-9_]+'],
                errors: [ForbiddenException::class, NotFoundException::class],
                openapi: new OpenApiOperation(summary: 'Une option de l\'utilisateur'),
                provider: AdminUserOptionProvider::class,
            ),
            new Patch(
                name: 'admin_user_option_patch',
                uriTemplate: '/admin/user_options/{id}',
                requirements: ['id' => '[a-z0-9_]+'],
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    PreconditionFailedException::class,
                    ValidationException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Modifie une option de l\'utilisateur',
                    description: 'La valeur doit être l\'une des valeurs de l\'option ; une option en lecture ' .
                        'seule n\'est pas modifiable.',
                ),
                input: UpdateUserOptionInput::class,
                provider: AdminUserOptionProvider::class,
                processor: UpdateAdminUserOptionProcessor::class,
            ),
        ],
    ),
]
final class AdminUserOption extends AbstractAdminOption {}
