<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : compte utilisateur du back-office
 */

namespace App\Api\V2\Resource\Admin\System\User;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Concurrency\VersionedResourceInterface;
use App\Api\V2\Exception\ConflictException;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Exception\PreconditionFailedException;
use App\Api\V2\Filter\Admin\AdminOrderFilter;
use App\Api\V2\Filter\Admin\RoleFilter;
use App\Api\V2\Filter\Admin\SearchFilter;
use App\Api\V2\Filter\Admin\StatusFilter;
use App\Api\V2\Input\Admin\System\User\CreateUserInput;
use App\Api\V2\Input\Admin\System\User\UpdateUserInput;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\System\User\AdminUserPermissions;
use App\Api\V2\State\Processor\Admin\System\User\CreateAdminUserProcessor;
use App\Api\V2\State\Processor\Admin\System\User\DeleteAdminUserProcessor;
use App\Api\V2\State\Processor\Admin\System\User\UpdateAdminUserProcessor;
use App\Api\V2\State\Provider\Admin\System\User\AdminUserCollectionProvider;
use App\Api\V2\State\Provider\Admin\System\User\AdminUserProvider;
use App\Enum\Admin\Module\CoreModuleId;
use App\Enum\Admin\System\User\Role;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminUser',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::USER->value],
        normalizationContext: ['groups' => ['admin_user:read', AdminUserPermissions::GROUP]],
        operations: [
            new GetCollection(
                name: 'admin_user_get_collection',
                uriTemplate: '/admin/users',
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les utilisateurs',
                    description: 'Comptes du back-office avec leur rôle, leur statut et leur dernière connexion.',
                ),
                normalizationContext: ['groups' => ['admin_user:list', AdminUserPermissions::GROUP]],
                provider: AdminUserCollectionProvider::class,
                parameters: [
                    SearchFilter::PARAMETER => new QueryParameter(
                        filter: SearchFilter::class,
                        properties: ['email', 'login', 'firstname', 'lastname'],
                        description: 'Recherche dans l\'adresse email, le login, le prénom et le nom, sans tenir ' .
                            'compte de la casse',
                    ),
                    AdminOrderFilter::PARAMETER => new QueryParameter(
                        filter: AdminOrderFilter::class,
                        properties: ['id', 'login', 'email', 'createdAt', 'updatedAt', 'lastLoginAt'],
                        description: 'Tri, order[id]=desc par défaut',
                    ),
                    StatusFilter::PARAMETER => new QueryParameter(
                        filter: StatusFilter::class,
                        property: 'disabled',
                        description: 'Comptes actifs ou désactivés',
                    ),
                    RoleFilter::PARAMETER => new QueryParameter(
                        filter: RoleFilter::class,
                        property: 'role',
                        description: 'Comptes d\'un rôle',
                    ),
                ],
            ),
            new Get(
                name: 'admin_user_get',
                uriTemplate: '/admin/users/{id}',
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(summary: 'Un utilisateur'),
                provider: AdminUserProvider::class,
            ),
            new Post(
                name: 'admin_user_post',
                uriTemplate: '/admin/users',
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Crée un utilisateur',
                    description: 'Le compte reçoit un mot de passe aléatoire et ses options par défaut ; un email ' .
                        'lui envoie le lien pour choisir son mot de passe. Un login vide reprend le début de ' .
                        'l\'adresse email. Seul le fondateur donne le rôle super_admin.',
                ),
                input: CreateUserInput::class,
                processor: CreateAdminUserProcessor::class,
            ),
            new Patch(
                name: 'admin_user_patch',
                uriTemplate: '/admin/users/{id}',
                requirements: ['id' => '\d+'],
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    PreconditionFailedException::class,
                    ValidationException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Modifie un utilisateur',
                    description: 'Un champ absent reste inchangé ; { "disabled": true } désactive le compte et ' .
                        'ferme ses sessions. Refusé (403) sur le compte fondateur, son propre compte, un compte ' .
                        'anonymisé et, sauf pour le fondateur, un super administrateur.',
                ),
                input: UpdateUserInput::class,
                provider: AdminUserProvider::class,
                processor: UpdateAdminUserProcessor::class,
            ),
            new Delete(
                name: 'admin_user_delete',
                uriTemplate: '/admin/users/{id}',
                requirements: ['id' => '\d+'],
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    PreconditionFailedException::class,
                    ConflictException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Supprime ou anonymise un utilisateur',
                    description: 'Selon les options du site, le compte est anonymisé ou supprimé, ses contenus ' .
                        'restant en ligne ; refusé en 409 quand la suppression des données est fermée.',
                ),
                provider: AdminUserProvider::class,
                processor: DeleteAdminUserProcessor::class,
            ),
        ],
    ),
]
final class AdminUser implements VersionedResourceInterface
{
    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_user:read', 'admin_user:list'])]
    public int $id = 0;

    /**
     * Adresse de connexion, null pour un compte anonymisé
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_user:read', 'admin_user:list'])]
    public ?string $email = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_user:read', 'admin_user:list'])]
    public string $login = '';

    #[ApiProperty(required: true)]
    #[Groups(['admin_user:read', 'admin_user:list'])]
    public ?string $firstname = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_user:read', 'admin_user:list'])]
    public ?string $lastname = null;

    #[ApiProperty(required: true, extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => Role::class])]
    #[Groups(['admin_user:read', 'admin_user:list'])]
    public string $role = '';

    #[ApiProperty(required: true)]
    #[Groups(['admin_user:read', 'admin_user:list'])]
    public bool $disabled = false;

    #[ApiProperty(required: true)]
    #[Groups(['admin_user:read', 'admin_user:list'])]
    public bool $founder = false;

    #[ApiProperty(required: true)]
    #[Groups(['admin_user:read', 'admin_user:list'])]
    public bool $anonymous = false;

    /**
     * Adresse publique de l'avatar, null sans avatar
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_user:read', 'admin_user:list'])]
    public ?string $avatar = null;

    /**
     * Dernière connexion au back-office, null si le compte ne s'est jamais connecté
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_user:read', 'admin_user:list'])]
    public ?string $lastLoginAt = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_user:read', 'admin_user:list'])]
    public ?string $createdAt = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_user:read', 'admin_user:list'])]
    public ?string $updatedAt = null;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_user:read', 'admin_user:list'])]
    public ?AdminUserPermissions $permissions = null;

    /**
     * Empreinte de la date et des champs modifiables : la date, à la seconde, ne suffit pas à distinguer deux écritures
     * @return string|null
     */
    public function getVersion(): ?string
    {
        return json_encode(
            [
                $this->updatedAt,
                $this->email,
                $this->login,
                $this->firstname,
                $this->lastname,
                $this->role,
                $this->disabled,
            ],
            JSON_THROW_ON_ERROR,
        );
    }
}
