<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 : choix du mot de passe par le lien reçu par email, sans connexion
 */

namespace App\Api\V2\Resource\System\Auth;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Exception\TooManyRequestsException;
use App\Api\V2\Input\System\Auth\CreatePasswordResetInput;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Processor\System\Auth\CreatePasswordResetProcessor;

#[
    ApiResource(
        extraProperties: [OperationSecurityMetadataFactory::ANONYMOUS => true],
        operations: [
            new Post(
                name: 'password_reset_post',
                uriTemplate: '/password_resets',
                status: 204,
                errors: [NotFoundException::class, TooManyRequestsException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Choisit le mot de passe avec la clé du lien reçu par email',
                    description: 'Sans token, même quand l\'API est fermée. La clé passe dans le corps ; inconnue, ' .
                        'déjà utilisée ou expirée, elle renvoie 404. Le mot de passe suit la politique du site, une ' .
                        'violation par règle manquante. La clé est effacée et les sessions de l\'utilisateur sont ' .
                        'fermées. Les tentatives sont limitées par IP.',
                ),
                input: CreatePasswordResetInput::class,
                output: false,
                processor: CreatePasswordResetProcessor::class,
            ),
            new NotExposed(uriTemplate: '/password_resets/{id}'),
        ],
    ),
]
final class PasswordReset
{
    #[ApiProperty(identifier: true)]
    public int $id = 0;
}
