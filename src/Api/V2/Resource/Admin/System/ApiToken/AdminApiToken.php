<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : token d'API
 */

namespace App\Api\V2\Resource\Admin\System\ApiToken;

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
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Exception\PreconditionFailedException;
use App\Api\V2\Filter\Admin\AdminOrderFilter;
use App\Api\V2\Filter\Admin\ApiTokenScopeFilter;
use App\Api\V2\Filter\Admin\SearchFilter;
use App\Api\V2\Filter\Admin\StatusFilter;
use App\Api\V2\Input\Admin\System\ApiToken\CreateApiTokenInput;
use App\Api\V2\Input\Admin\System\ApiToken\UpdateApiTokenInput;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\State\Processor\Admin\System\ApiToken\CreateAdminApiTokenProcessor;
use App\Api\V2\State\Processor\Admin\System\ApiToken\DeleteAdminApiTokenProcessor;
use App\Api\V2\State\Processor\Admin\System\ApiToken\UpdateAdminApiTokenProcessor;
use App\Api\V2\State\Provider\Admin\System\ApiToken\AdminApiTokenCollectionProvider;
use App\Api\V2\State\Provider\Admin\System\ApiToken\AdminApiTokenProvider;
use App\Enum\Admin\Module\CoreModuleId;
use App\Enum\Admin\System\ApiToken\ApiTokenRole;
use App\Enum\Admin\System\ApiToken\ApiTokenScope;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminApiToken',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::API_TOKEN->value],
        normalizationContext: ['groups' => ['admin_api_token:read', Permissions::GROUP]],
        operations: [
            new GetCollection(
                name: 'admin_api_token_get_collection',
                uriTemplate: '/admin/api_tokens',
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les tokens d\'API',
                    description: 'Tokens publics et du back-office, sans le token interne du back-office ni la ' .
                        'valeur des tokens.',
                ),
                normalizationContext: ['groups' => ['admin_api_token:list', Permissions::GROUP]],
                provider: AdminApiTokenCollectionProvider::class,
                parameters: [
                    SearchFilter::PARAMETER => new QueryParameter(
                        filter: SearchFilter::class,
                        properties: ['name'],
                        description: 'Recherche dans le nom, sans tenir compte de la casse',
                    ),
                    AdminOrderFilter::PARAMETER => new QueryParameter(
                        filter: AdminOrderFilter::class,
                        properties: ['id', 'name', 'createdAt', 'lastUsedAt', 'expiresAt'],
                        description: 'Tri, order[id]=desc par défaut',
                    ),
                    StatusFilter::PARAMETER => new QueryParameter(
                        filter: StatusFilter::class,
                        property: 'disabled',
                        description: 'Tokens actifs ou désactivés',
                    ),
                    ApiTokenScopeFilter::PARAMETER => new QueryParameter(
                        filter: ApiTokenScopeFilter::class,
                        property: 'scope',
                        description: 'Tokens d\'un type',
                    ),
                ],
            ),
            new Get(
                name: 'admin_api_token_get',
                uriTemplate: '/admin/api_tokens/{id}',
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(summary: 'Un token d\'API'),
                provider: AdminApiTokenProvider::class,
            ),
            new Post(
                name: 'admin_api_token_post',
                uriTemplate: '/admin/api_tokens',
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Crée un token d\'API',
                    description: 'La valeur est créée par le serveur et rendue en clair dans token, une seule fois. ' .
                        'Le rôle ne sert qu\'aux tokens publics ; le type ne change plus ensuite.',
                ),
                normalizationContext: [
                    'groups' => ['admin_api_token:read', 'admin_api_token:secret', Permissions::GROUP],
                ],
                input: CreateApiTokenInput::class,
                processor: CreateAdminApiTokenProcessor::class,
            ),
            new Patch(
                name: 'admin_api_token_patch',
                uriTemplate: '/admin/api_tokens/{id}',
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class, PreconditionFailedException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Modifie un token d\'API',
                    description: 'Un champ absent reste inchangé ; expiresAt vide retire l\'expiration ; ' .
                        '{ "disabled": true } désactive le token.',
                ),
                input: UpdateApiTokenInput::class,
                provider: AdminApiTokenProvider::class,
                processor: UpdateAdminApiTokenProcessor::class,
            ),
            new Delete(
                name: 'admin_api_token_delete',
                uriTemplate: '/admin/api_tokens/{id}',
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class, PreconditionFailedException::class],
                openapi: new OpenApiOperation(
                    summary: 'Supprime un token d\'API',
                    description: 'Les sessions ouvertes avec ce token sont fermées.',
                ),
                provider: AdminApiTokenProvider::class,
                processor: DeleteAdminApiTokenProcessor::class,
            ),
        ],
    ),
]
final class AdminApiToken implements VersionedResourceInterface
{
    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_api_token:read', 'admin_api_token:list'])]
    public int $id = 0;

    #[ApiProperty(required: true)]
    #[Groups(['admin_api_token:read', 'admin_api_token:list'])]
    public string $name = '';

    #[ApiProperty(required: true)]
    #[Groups(['admin_api_token:read', 'admin_api_token:list'])]
    public ?string $comment = null;

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => ApiTokenScope::class],
        ),
    ]
    #[Groups(['admin_api_token:read', 'admin_api_token:list'])]
    public string $scope = '';

    /**
     * Rôle d'un token public, null pour un token du back-office dont les droits sont ceux de l'utilisateur
     */
    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => ApiTokenRole::class],
        ),
    ]
    #[Groups(['admin_api_token:read', 'admin_api_token:list'])]
    public ?string $role = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_api_token:read', 'admin_api_token:list'])]
    public ?string $expiresAt = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_api_token:read', 'admin_api_token:list'])]
    public bool $expired = false;

    #[ApiProperty(required: true)]
    #[Groups(['admin_api_token:read', 'admin_api_token:list'])]
    public bool $disabled = false;

    #[ApiProperty(required: true)]
    #[Groups(['admin_api_token:read', 'admin_api_token:list'])]
    public ?string $lastUsedAt = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_api_token:read', 'admin_api_token:list'])]
    public ?string $createdAt = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_api_token:read', 'admin_api_token:list'])]
    public ?string $updatedAt = null;

    /**
     * Valeur en clair, rendue une seule fois par la création
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_api_token:secret'])]
    public ?string $token = null;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_api_token:read', 'admin_api_token:list'])]
    public ?Permissions $permissions = null;

    /**
     * Empreinte de la date et des champs modifiables
     * @return string|null
     */
    public function getVersion(): ?string
    {
        return json_encode(
            [$this->updatedAt, $this->name, $this->comment, $this->role, $this->expiresAt, $this->disabled],
            JSON_THROW_ON_ERROR,
        );
    }
}
