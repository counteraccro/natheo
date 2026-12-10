<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : compte de l'utilisateur de la session
 */

namespace App\Api\V2\Resource\Admin\System\Account;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Concurrency\VersionedResourceInterface;
use App\Api\V2\Exception\ConflictException;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\PreconditionFailedException;
use App\Api\V2\Input\Admin\System\Account\UpdateAccountInput;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\State\Processor\Admin\System\Account\DeleteAdminAccountProcessor;
use App\Api\V2\State\Processor\Admin\System\Account\UpdateAdminAccountProcessor;
use App\Api\V2\State\Provider\Admin\System\Account\AdminAccountProvider;
use App\Enum\Admin\Module\CoreModuleId;
use App\Enum\Admin\System\User\Role;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminAccount',
        extraProperties: [
            OperationSecurityMetadataFactory::MODULE => CoreModuleId::MY_ACCOUNT->value,
            OperationSecurityMetadataFactory::LOCKED => true,
        ],
        normalizationContext: ['groups' => ['admin_account:read', Permissions::GROUP]],
        provider: AdminAccountProvider::class,
        operations: [
            new Get(
                name: 'admin_account_get',
                uriTemplate: '/admin/account',
                errors: [ForbiddenException::class],
                openapi: new OpenApiOperation(
                    summary: 'Le compte de l\'utilisateur',
                    description: 'Profil de l\'utilisateur de la session ; permissions.disable et ' .
                        'permissions.delete disent s\'il peut désactiver ou supprimer son compte.',
                ),
            ),
            new Patch(
                name: 'admin_account_patch',
                uriTemplate: '/admin/account',
                errors: [
                    ForbiddenException::class,
                    PreconditionFailedException::class,
                    ValidationException::class,
                    ConflictException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Modifie le compte de l\'utilisateur',
                    description: 'Un champ absent reste inchangé. { "disabled": true } désactive le compte et ferme ' .
                        'ses sessions, refusé en 409 à un super administrateur et en 422 avec un autre champ.',
                ),
                input: UpdateAccountInput::class,
                processor: UpdateAdminAccountProcessor::class,
            ),
            new Delete(
                name: 'admin_account_delete',
                uriTemplate: '/admin/account',
                errors: [ForbiddenException::class, PreconditionFailedException::class, ConflictException::class],
                openapi: new OpenApiOperation(
                    summary: 'Supprime ou anonymise le compte de l\'utilisateur',
                    description: 'Selon les options du site ; refusé en 409 à un super administrateur et quand la ' .
                        'suppression des données est fermée.',
                ),
                processor: DeleteAdminAccountProcessor::class,
            ),
        ],
    ),
]
final class AdminAccount implements VersionedResourceInterface
{
    #[ApiProperty(required: true, identifier: false)]
    #[Groups(['admin_account:read'])]
    public int $id = 0;

    #[ApiProperty(required: true)]
    #[Groups(['admin_account:read'])]
    public string $email = '';

    #[ApiProperty(required: true)]
    #[Groups(['admin_account:read'])]
    public string $login = '';

    #[ApiProperty(required: true)]
    #[Groups(['admin_account:read'])]
    public ?string $firstname = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_account:read'])]
    public ?string $lastname = null;

    /**
     * Présentation affichée sur le site selon le thème
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_account:read'])]
    public ?string $description = null;

    #[ApiProperty(required: true, extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => Role::class])]
    #[Groups(['admin_account:read'])]
    public string $role = '';

    #[ApiProperty(required: true)]
    #[Groups(['admin_account:read'])]
    public bool $founder = false;

    /**
     * Adresse publique de l'avatar, null sans avatar
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_account:read'])]
    public ?string $avatar = null;

    /**
     * Connexion en cours au back-office
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_account:read'])]
    public ?string $lastLoginAt = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_account:read'])]
    public ?string $createdAt = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_account:read'])]
    public ?string $updatedAt = null;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_account:read'])]
    public ?Permissions $permissions = null;

    /**
     * Empreinte de la date et des champs modifiables
     * @return string|null
     */
    public function getVersion(): ?string
    {
        return json_encode(
            [$this->updatedAt, $this->login, $this->firstname, $this->lastname, $this->description],
            JSON_THROW_ON_ERROR,
        );
    }
}
