<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 : demande de réinitialisation du mot de passe, sans connexion
 */

namespace App\Api\V2\Resource\System\Auth;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\TooManyRequestsException;
use App\Api\V2\Input\System\Auth\CreatePasswordResetRequestInput;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Processor\System\Auth\CreatePasswordResetRequestProcessor;

#[
    ApiResource(
        extraProperties: [OperationSecurityMetadataFactory::ANONYMOUS => true],
        operations: [
            new Post(
                name: 'password_reset_request_post',
                uriTemplate: '/password_reset_requests',
                status: 202,
                errors: [TooManyRequestsException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Demande un lien de choix du mot de passe',
                    description: 'Sans token, même quand l\'API est fermée. Un compte actif reçoit par email un lien ' .
                        'valable le temps fixé dans les options du site. La réponse est la même que le compte ' .
                        'existe ou non, et les demandes sont limitées par IP et par email.',
                ),
                input: CreatePasswordResetRequestInput::class,
                output: false,
                processor: CreatePasswordResetRequestProcessor::class,
            ),
            new NotExposed(uriTemplate: '/password_reset_requests/{id}'),
        ],
    ),
]
final class PasswordResetRequest
{
    #[ApiProperty(identifier: true)]
    public int $id = 0;
}
