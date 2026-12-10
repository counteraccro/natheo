<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : réinitialisation du mot de passe d'un utilisateur
 */

namespace App\Api\V2\Resource\Admin\System\User;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Input\Admin\System\User\CreateUserPasswordResetInput;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Processor\Admin\System\User\CreateAdminUserPasswordResetProcessor;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminUserPasswordReset',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::USER->value],
        normalizationContext: ['groups' => ['admin_user_password_reset:read']],
        operations: [
            new Post(
                name: 'admin_user_password_reset_post',
                uriTemplate: '/admin/user_password_resets',
                errors: [ForbiddenException::class, NotFoundException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Réinitialise le mot de passe d\'un utilisateur',
                    description: 'Envoie au compte un lien pour choisir un nouveau mot de passe, l\'ancien restant ' .
                        'valable jusque-là. Refusé (403) sur un compte que l\'utilisateur ne peut pas gérer ou ' .
                        'désactivé. mailSent est faux quand l\'email n\'a pas pu partir.',
                ),
                input: CreateUserPasswordResetInput::class,
                processor: CreateAdminUserPasswordResetProcessor::class,
            ),
            new NotExposed(uriTemplate: '/admin/user_password_resets/{id}'),
        ],
    ),
]
final class AdminUserPasswordReset
{
    #[ApiProperty(identifier: true)]
    public int $id = 0;

    /**
     * Identifiant du compte concerné
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_user_password_reset:read'])]
    public int $user = 0;

    /**
     * Vrai si l'email est parti
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_user_password_reset:read'])]
    public bool $mailSent = false;
}
