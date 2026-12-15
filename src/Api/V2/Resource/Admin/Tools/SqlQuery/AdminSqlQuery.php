<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Ressource API v2 d'administration : requête enregistrée dans le gestionnaire SQL
 */

namespace App\Api\V2\Resource\Admin\Tools\SqlQuery;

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
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Exception\PreconditionFailedException;
use App\Api\V2\Filter\Admin\AdminOrderFilter;
use App\Api\V2\Filter\Admin\AuthorFilter;
use App\Api\V2\Filter\Admin\SearchFilter;
use App\Api\V2\Filter\Admin\StatusFilter;
use App\Api\V2\Input\Admin\Tools\SqlQuery\CreateSqlQueryInput;
use App\Api\V2\Input\Admin\Tools\SqlQuery\UpdateSqlQueryInput;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\State\Processor\Admin\Tools\SqlQuery\CreateAdminSqlQueryProcessor;
use App\Api\V2\State\Processor\Admin\Tools\SqlQuery\DeleteAdminSqlQueryProcessor;
use App\Api\V2\State\Processor\Admin\Tools\SqlQuery\UpdateAdminSqlQueryProcessor;
use App\Api\V2\State\Provider\Admin\Tools\SqlQuery\AdminSqlQueryCollectionProvider;
use App\Api\V2\State\Provider\Admin\Tools\SqlQuery\AdminSqlQueryProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminSqlQuery',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::SQL_MANAGER->value],
        normalizationContext: ['groups' => ['admin_sql_query:read', Permissions::GROUP, AdminAuthor::GROUP]],
        operations: [
            new GetCollection(
                name: 'admin_sql_query_get_collection',
                uriTemplate: '/admin/sql_queries',
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les requêtes du gestionnaire SQL',
                    description: 'Recherche dans le nom et le texte de la requête, filtre par statut et par auteur.',
                ),
                normalizationContext: ['groups' => ['admin_sql_query:list', Permissions::GROUP, AdminAuthor::GROUP]],
                provider: AdminSqlQueryCollectionProvider::class,
                parameters: [
                    SearchFilter::PARAMETER => new QueryParameter(
                        filter: SearchFilter::class,
                        properties: ['name', 'query'],
                        description: 'Recherche dans le nom et la requête, sans tenir compte de la casse',
                    ),
                    AdminOrderFilter::PARAMETER => new QueryParameter(
                        filter: AdminOrderFilter::class,
                        properties: ['id', 'name', 'createdAt', 'updatedAt'],
                        description: 'Tri, order[id]=desc par défaut',
                    ),
                    StatusFilter::PARAMETER => new QueryParameter(
                        filter: StatusFilter::class,
                        property: 'disabled',
                        description: 'Requêtes actives ou désactivées',
                    ),
                    AuthorFilter::PARAMETER => new QueryParameter(
                        filter: AuthorFilter::class,
                        property: 'author',
                        description: 'Requêtes de l\'utilisateur de la session',
                    ),
                ],
            ),
            new Get(
                name: 'admin_sql_query_get',
                uriTemplate: '/admin/sql_queries/{id}',
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(summary: 'Une requête du gestionnaire SQL'),
                provider: AdminSqlQueryProvider::class,
            ),
            new Post(
                name: 'admin_sql_query_post',
                uriTemplate: '/admin/sql_queries',
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Enregistre une requête dans le gestionnaire SQL',
                    description: 'Sans nom, la requête reçoit un nom par défaut. Une requête qui ne serait pas ' .
                        'exécutable en lecture seule est refusée en 422.',
                ),
                input: CreateSqlQueryInput::class,
                processor: CreateAdminSqlQueryProcessor::class,
            ),
            new Patch(
                name: 'admin_sql_query_patch',
                uriTemplate: '/admin/sql_queries/{id}',
                requirements: ['id' => '\d+'],
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    PreconditionFailedException::class,
                    ValidationException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Modifie une requête du gestionnaire SQL',
                    description: 'Un champ absent reste inchangé ; { "disabled": true } désactive la requête.',
                ),
                input: UpdateSqlQueryInput::class,
                provider: AdminSqlQueryProvider::class,
                processor: UpdateAdminSqlQueryProcessor::class,
            ),
            new Delete(
                name: 'admin_sql_query_delete',
                uriTemplate: '/admin/sql_queries/{id}',
                requirements: ['id' => '\d+'],
                errors: [ForbiddenException::class, NotFoundException::class, PreconditionFailedException::class],
                openapi: new OpenApiOperation(
                    summary: 'Supprime une requête du gestionnaire SQL',
                    description: 'Refusé en 403 quand la suppression des données est désactivée.',
                ),
                provider: AdminSqlQueryProvider::class,
                processor: DeleteAdminSqlQueryProcessor::class,
            ),
        ],
    ),
]
final class AdminSqlQuery implements VersionedResourceInterface
{
    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_sql_query:read', 'admin_sql_query:list'])]
    public int $id = 0;

    #[ApiProperty(required: true)]
    #[Groups(['admin_sql_query:read', 'admin_sql_query:list'])]
    public string $name = '';

    #[ApiProperty(required: true)]
    #[Groups(['admin_sql_query:read', 'admin_sql_query:list'])]
    public string $query = '';

    /**
     * Une requête désactivée reste lisible et modifiable
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_sql_query:read', 'admin_sql_query:list'])]
    public bool $disabled = false;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_sql_query:read', 'admin_sql_query:list'])]
    public ?AdminAuthor $author = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_sql_query:read', 'admin_sql_query:list'])]
    public ?string $createdAt = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_sql_query:read', 'admin_sql_query:list'])]
    public ?string $updatedAt = null;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_sql_query:read', 'admin_sql_query:list'])]
    public ?Permissions $permissions = null;

    /**
     * Empreinte de la date et du contenu : la date, à la seconde, ne suffit pas à distinguer deux écritures
     * @return string|null
     */
    public function getVersion(): ?string
    {
        return json_encode([$this->updatedAt, $this->name, $this->query, $this->disabled], JSON_THROW_ON_ERROR);
    }
}
