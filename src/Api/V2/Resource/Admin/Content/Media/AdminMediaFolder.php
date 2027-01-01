<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : dossier de la médiathèque
 */

namespace App\Api\V2\Resource\Admin\Content\Media;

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
use App\Api\V2\Filter\Admin\AuthorFilter;
use App\Api\V2\Filter\Admin\BooleanFilter;
use App\Api\V2\Filter\Admin\IdentifierFilter;
use App\Api\V2\Filter\Admin\SearchFilter;
use App\Api\V2\Input\Admin\Content\Media\CreateMediaFolderInput;
use App\Api\V2\Input\Admin\Content\Media\UpdateMediaFolderInput;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Content\Media\AdminMediaFolderPathItem;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\State\Processor\Admin\Content\Media\CreateAdminMediaFolderProcessor;
use App\Api\V2\State\Processor\Admin\Content\Media\DeleteAdminMediaFolderProcessor;
use App\Api\V2\State\Processor\Admin\Content\Media\UpdateAdminMediaFolderProcessor;
use App\Api\V2\State\Provider\Admin\Content\Media\AdminMediaFolderCollectionProvider;
use App\Api\V2\State\Provider\Admin\Content\Media\AdminMediaFolderProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminMediaFolder',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::MEDIA->value],
        normalizationContext: [
            'groups' => [
                'admin_media_folder:read',
                Permissions::GROUP,
                AdminAuthor::GROUP,
                AdminMediaFolderPathItem::GROUP,
            ],
        ],
        operations: [
            new GetCollection(
                name: 'admin_media_folder_get_collection',
                uriTemplate: '/admin/media_folders',
                extraProperties: [OperationSecurityMetadataFactory::FRONT_ALLOWED => true],
                paginationItemsPerPage: 50,
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les dossiers de la médiathèque',
                    description: 'Sous-dossiers d\'un dossier (racine sans parent), hors corbeille. trash=true liste ' .
                        'les dossiers mis à la corbeille eux-mêmes, une recherche porte sur toute la médiathèque et ' .
                        'tree=true donne tous les dossiers hors corbeille, sans pagination.',
                ),
                provider: AdminMediaFolderCollectionProvider::class,
                parameters: [
                    'parent' => new QueryParameter(
                        filter: IdentifierFilter::class,
                        property: 'folderPath',
                        description: 'Dossier parent, racine si absent ; ignoré par la recherche et la corbeille',
                    ),
                    SearchFilter::PARAMETER => new QueryParameter(
                        filter: SearchFilter::class,
                        properties: ['name'],
                        description: 'Recherche dans le nom, dans toute la médiathèque',
                    ),
                    'trash' => new QueryParameter(
                        filter: BooleanFilter::class,
                        property: 'trashed',
                        description: 'true : dossiers mis à la corbeille',
                    ),
                    'tree' => new QueryParameter(
                        filter: BooleanFilter::class,
                        property: 'folderPath',
                        description: 'true : tous les dossiers hors corbeille, triés par nom, sans pagination',
                    ),
                    AuthorFilter::PARAMETER => new QueryParameter(
                        filter: AuthorFilter::class,
                        property: 'author',
                        description: 'Dossiers de l\'utilisateur de la session',
                    ),
                    AdminOrderFilter::PARAMETER => new QueryParameter(
                        filter: AdminOrderFilter::class,
                        properties: ['name', 'createdAt'],
                        description: 'Tri, order[name]=asc par défaut',
                    ),
                ],
            ),
            new Get(
                name: 'admin_media_folder_get',
                uriTemplate: '/admin/media_folders/{id}',
                extraProperties: [OperationSecurityMetadataFactory::FRONT_ALLOWED => true],
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(summary: 'Un dossier de la médiathèque'),
                provider: AdminMediaFolderProvider::class,
            ),
            new Post(
                name: 'admin_media_folder_post',
                uriTemplate: '/admin/media_folders',
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Crée un dossier',
                    description: 'Dans le dossier parent, à la racine sans parent. Le nom est unique dans son ' .
                        'parent, sans tenir compte de la casse.',
                ),
                input: CreateMediaFolderInput::class,
                processor: CreateAdminMediaFolderProcessor::class,
            ),
            new Patch(
                name: 'admin_media_folder_patch',
                uriTemplate: '/admin/media_folders/{id}',
                requirements: ['id' => '\d+'],
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    PreconditionFailedException::class,
                    ConflictException::class,
                    ValidationException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Modifie un dossier',
                    description: 'Un champ absent reste inchangé. parent déplace le dossier (null : racine), ni ' .
                        'dans lui-même ni dans un descendant. { "trashed": true } le met à la corbeille avec son ' .
                        'contenu et false le restaure, à la racine si son parent est encore à la corbeille. ' .
                        'Déplacer, jeter ou restaurer exige les droits sur tout le contenu du dossier.',
                ),
                input: UpdateMediaFolderInput::class,
                provider: AdminMediaFolderProvider::class,
                processor: UpdateAdminMediaFolderProcessor::class,
            ),
            new Delete(
                name: 'admin_media_folder_delete',
                uriTemplate: '/admin/media_folders/{id}',
                requirements: ['id' => '\d+'],
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    PreconditionFailedException::class,
                    ConflictException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Supprime définitivement un dossier',
                    description: 'Seulement un dossier mis à la corbeille, avec ce qui a été jeté avec lui. ' .
                        'Refusé en 409 tant qu\'une page, une FAQ ou un carrousel affiche l\'un de ses médias.',
                ),
                provider: AdminMediaFolderProvider::class,
                processor: DeleteAdminMediaFolderProcessor::class,
            ),
        ],
    ),
]
final class AdminMediaFolder implements VersionedResourceInterface
{
    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_media_folder:read'])]
    public int $id = 0;

    #[ApiProperty(required: true)]
    #[Groups(['admin_media_folder:read'])]
    public string $name = '';

    /**
     * Dossiers parents, de la racine au parent, vide pour un dossier de la racine
     * @var AdminMediaFolderPathItem[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_media_folder:read'])]
    public array $folderPath = [];

    #[ApiProperty(required: true)]
    #[Groups(['admin_media_folder:read'])]
    public bool $trashed = false;

    #[ApiProperty(required: true)]
    #[Groups(['admin_media_folder:read'])]
    public ?string $trashedAt = null;

    /**
     * Médias de tout le sous-arbre : hors corbeille, ou jetés avec le dossier quand il est à la corbeille
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_media_folder:read'])]
    public int $mediaCount = 0;

    /**
     * Poids en octets des médias comptés par mediaCount
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_media_folder:read'])]
    public int $size = 0;

    /**
     * Sous-dossiers directs, comptés comme mediaCount
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_media_folder:read'])]
    public int $folderCount = 0;

    /**
     * Miniatures des derniers médias du sous-arbre, trois au plus, vide à la corbeille
     * @var string[]
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_media_folder:read'])]
    public array $previewUrls = [];

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_media_folder:read'])]
    public ?AdminAuthor $author = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_media_folder:read'])]
    public ?string $createdAt = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_media_folder:read'])]
    public ?string $updatedAt = null;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_media_folder:read'])]
    public ?Permissions $permissions = null;

    /**
     * Empreinte de la date, du nom, du parent et de la corbeille
     * @return string|null
     */
    public function getVersion(): ?string
    {
        return json_encode(
            [
                $this->updatedAt,
                $this->name,
                array_map(fn(AdminMediaFolderPathItem $item) => $item->id, $this->folderPath),
                $this->trashed,
            ],
            JSON_THROW_ON_ERROR,
        );
    }
}
