<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : mot de passe de l'utilisateur de la session
 */

namespace App\Api\V2\Resource\Admin\System\Account;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Input\Admin\System\Account\UpdateAccountPasswordInput;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Processor\Admin\System\Account\UpdateAdminAccountPasswordProcessor;
use App\Api\V2\State\Provider\Admin\System\Account\AdminAccountPasswordProvider;
use App\Enum\Admin\Module\CoreModuleId;

#[
    ApiResource(
        shortName: 'AdminAccountPassword',
        extraProperties: [
            OperationSecurityMetadataFactory::MODULE => CoreModuleId::MY_ACCOUNT->value,
            OperationSecurityMetadataFactory::LOCKED => true,
        ],
        operations: [
            new Patch(
                name: 'admin_account_password_patch',
                uriTemplate: '/admin/account_password',
                status: 204,
                errors: [ForbiddenException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Change le mot de passe de l\'utilisateur',
                    description: 'Le mot de passe actuel est demandé ; le nouveau suit la politique du site, une ' .
                        'violation par règle manquante. Les autres sessions de l\'utilisateur sont fermées, celle de ' .
                        'la requête reste ouverte.',
                ),
                input: UpdateAccountPasswordInput::class,
                output: false,
                provider: AdminAccountPasswordProvider::class,
                processor: UpdateAdminAccountPasswordProcessor::class,
            ),
            new NotExposed(uriTemplate: '/admin/account_password'),
        ],
    ),
]
final class AdminAccountPassword
{
    #[ApiProperty(identifier: false)]
    public int $id = 0;
}
