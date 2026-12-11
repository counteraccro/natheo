<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : avatar de l'utilisateur de la session
 */

namespace App\Api\V2\Resource\Admin\System\Account;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Input\Admin\System\Account\CreateAccountAvatarInput;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Serializer\MultipartDecoder;
use App\Api\V2\State\Processor\Admin\System\Account\CreateAdminAccountAvatarProcessor;
use App\Api\V2\State\Processor\Admin\System\Account\DeleteAdminAccountAvatarProcessor;
use App\Api\V2\State\Provider\Admin\System\Account\AdminAccountAvatarProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminAccountAvatar',
        extraProperties: [
            OperationSecurityMetadataFactory::MODULE => CoreModuleId::MY_ACCOUNT->value,
            OperationSecurityMetadataFactory::LOCKED => true,
        ],
        normalizationContext: ['groups' => ['admin_account_avatar:read']],
        provider: AdminAccountAvatarProvider::class,
        operations: [
            new Post(
                name: 'admin_account_avatar_post',
                uriTemplate: '/admin/account_avatar',
                inputFormats: [MultipartDecoder::FORMAT => ['multipart/form-data']],
                errors: [ForbiddenException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Remplace l\'avatar de l\'utilisateur',
                    description: 'Formulaire multipart/form-data, image GIF, JPG ou PNG de 1 Mo au plus. L\'ancien ' .
                        'fichier n\'est supprimé qu\'après l\'enregistrement du nouveau.',
                ),
                input: CreateAccountAvatarInput::class,
                processor: CreateAdminAccountAvatarProcessor::class,
            ),
            new Delete(
                name: 'admin_account_avatar_delete',
                uriTemplate: '/admin/account_avatar',
                errors: [ForbiddenException::class],
                openapi: new OpenApiOperation(summary: 'Retire l\'avatar de l\'utilisateur'),
                processor: DeleteAdminAccountAvatarProcessor::class,
            ),
            new NotExposed(uriTemplate: '/admin/account_avatar'),
        ],
    ),
]
final class AdminAccountAvatar
{
    /**
     * Adresse publique de l'avatar, null sans avatar
     */
    #[ApiProperty(required: true, identifier: false)]
    #[Groups(['admin_account_avatar:read'])]
    public ?string $avatar = null;
}
