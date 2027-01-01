<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : média de la médiathèque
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
use App\Api\V2\Filter\Admin\MediaTypeFilter;
use App\Api\V2\Filter\Admin\SearchFilter;
use App\Api\V2\Input\Admin\Content\Media\CreateMediaInput;
use App\Api\V2\Input\Admin\Content\Media\UpdateMediaInput;
use App\Api\V2\Metadata\AcceptLanguageParameter;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\LocaleParameter;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Content\Media\AdminMediaFolderPathItem;
use App\Api\V2\Output\Admin\Content\Media\AdminMediaTranslation;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\Trait\AdminTranslationsTrait;
use App\Api\V2\Serializer\MultipartDecoder;
use App\Api\V2\State\Processor\Admin\Content\Media\CreateAdminMediaProcessor;
use App\Api\V2\State\Processor\Admin\Content\Media\DeleteAdminMediaProcessor;
use App\Api\V2\State\Processor\Admin\Content\Media\UpdateAdminMediaProcessor;
use App\Api\V2\State\Provider\Admin\Content\Media\AdminMediaCollectionProvider;
use App\Api\V2\State\Provider\Admin\Content\Media\AdminMediaProvider;
use App\Enum\Admin\Content\Media\MediaType;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminMedia',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::MEDIA->value],
        normalizationContext: [
            'groups' => [
                'admin_media:read',
                Permissions::GROUP,
                AdminAuthor::GROUP,
                AdminMediaTranslation::GROUP,
                AdminMediaFolderPathItem::GROUP,
            ],
        ],
        operations: [
            new GetCollection(
                name: 'admin_media_get_collection',
                uriTemplate: '/admin/medias',
                extraProperties: [OperationSecurityMetadataFactory::FRONT_ALLOWED => true],
                paginationItemsPerPage: 24,
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les médias',
                    description: 'Médias d\'un dossier (racine sans folder), hors corbeille. trash=true liste les ' .
                        'éléments mis à la corbeille eux-mêmes ; une recherche porte sur toute la médiathèque.',
                ),
                normalizationContext: [
                    'groups' => [
                        'admin_media:list',
                        Permissions::GROUP,
                        AdminAuthor::GROUP,
                        AdminMediaFolderPathItem::GROUP,
                    ],
                ],
                provider: AdminMediaCollectionProvider::class,
                parameters: [
                    'folder' => new QueryParameter(
                        filter: IdentifierFilter::class,
                        property: 'folderPath',
                        description: 'Dossier affiché, racine si absent ; ignoré par la recherche et la corbeille',
                    ),
                    SearchFilter::PARAMETER => new QueryParameter(
                        filter: SearchFilter::class,
                        properties: ['name', 'title'],
                        description: 'Recherche dans le nom du fichier et le titre, dans toute la médiathèque',
                    ),
                    MediaTypeFilter::PARAMETER => new QueryParameter(
                        filter: MediaTypeFilter::class,
                        property: 'type',
                        description: 'Type de média',
                    ),
                    'trash' => new QueryParameter(
                        filter: BooleanFilter::class,
                        property: 'trashed',
                        description: 'true : éléments mis à la corbeille',
                    ),
                    'missingAlt' => new QueryParameter(
                        filter: BooleanFilter::class,
                        property: 'alt',
                        description: 'true : images sans texte alternatif dans la langue par défaut',
                    ),
                    AuthorFilter::PARAMETER => new QueryParameter(
                        filter: AuthorFilter::class,
                        property: 'author',
                        description: 'Médias de l\'utilisateur de la session',
                    ),
                    AdminOrderFilter::PARAMETER => new QueryParameter(
                        filter: AdminOrderFilter::class,
                        properties: ['createdAt', 'name', 'title', 'size', 'type'],
                        description: 'Tri, order[createdAt]=desc par défaut',
                    ),
                    new LocaleParameter(),
                    new AcceptLanguageParameter(),
                ],
            ),
            new Get(
                name: 'admin_media_get',
                uriTemplate: '/admin/medias/{id}',
                extraProperties: [OperationSecurityMetadataFactory::FRONT_ALLOWED => true],
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(summary: 'Un média'),
                provider: AdminMediaProvider::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new Post(
                name: 'admin_media_post',
                uriTemplate: '/admin/medias',
                inputFormats: [MultipartDecoder::FORMAT => ['multipart/form-data']],
                errors: [ValidationException::class, ConflictException::class],
                openapi: new OpenApiOperation(
                    summary: 'Envoie un média',
                    description: 'Formulaire multipart/form-data. Un fichier identique à un média hors corbeille ' .
                        'est refusé en 409, instance donnant l\'IRI de ce média, sauf avec allowDuplicate=true. ' .
                        'Les dimensions, la durée et la couverture ne servent qu\'aux vidéos.',
                ),
                input: CreateMediaInput::class,
                processor: CreateAdminMediaProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new Patch(
                name: 'admin_media_patch',
                uriTemplate: '/admin/medias/{id}',
                requirements: ['id' => '\d+'],
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    PreconditionFailedException::class,
                    ConflictException::class,
                    ValidationException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Modifie un média',
                    description: 'Un champ absent reste inchangé. folder déplace le média (null : racine), ' .
                        '{ "trashed": true } le met à la corbeille et false le restaure, à la racine si son ' .
                        'dossier est encore à la corbeille. Un média à la corbeille ne se modifie pas (409).',
                ),
                input: UpdateMediaInput::class,
                provider: AdminMediaProvider::class,
                processor: UpdateAdminMediaProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new Delete(
                name: 'admin_media_delete',
                uriTemplate: '/admin/medias/{id}',
                requirements: ['id' => '\d+'],
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    PreconditionFailedException::class,
                    ConflictException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Supprime définitivement un média',
                    description: 'Seulement un média mis à la corbeille, refusé en 409 tant qu\'une page ou une ' .
                        'FAQ l\'affiche.',
                ),
                provider: AdminMediaProvider::class,
                processor: DeleteAdminMediaProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
        ],
    ),
]
final class AdminMedia implements VersionedResourceInterface
{
    use AdminTranslationsTrait;

    /**
     * Groupe de sérialisation du média affiché dans une autre ressource
     * @var string
     */
    public const string EMBED_GROUP = 'admin_media:embed';

    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_media:read', 'admin_media:list', self::EMBED_GROUP])]
    public int $id = 0;

    /**
     * Nom du fichier envoyé, repris au téléchargement
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_media:read', 'admin_media:list'])]
    public string $name = '';

    /**
     * Titre dans la langue de contenu, à défaut dans la langue par défaut du site
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_media:read', 'admin_media:list', self::EMBED_GROUP])]
    public string $title = '';

    /**
     * Texte alternatif dans la langue de contenu, à défaut dans la langue par défaut du site
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_media:read', 'admin_media:list', self::EMBED_GROUP])]
    public ?string $alt = null;

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MediaType::class],
        ),
    ]
    #[Groups(['admin_media:read', 'admin_media:list'])]
    public string $type = '';

    #[ApiProperty(required: true)]
    #[Groups(['admin_media:read', 'admin_media:list'])]
    public string $mimeType = '';

    #[ApiProperty(required: true)]
    #[Groups(['admin_media:read', 'admin_media:list'])]
    public string $extension = '';

    /**
     * Poids en octets
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_media:read', 'admin_media:list'])]
    public int $size = 0;

    #[ApiProperty(required: true)]
    #[Groups(['admin_media:read', 'admin_media:list', self::EMBED_GROUP])]
    public ?int $width = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_media:read', 'admin_media:list', self::EMBED_GROUP])]
    public ?int $height = null;

    /**
     * Durée d'une vidéo, en secondes
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_media:read', 'admin_media:list'])]
    public ?int $duration = null;

    /**
     * Adresse publique du fichier, null à la corbeille
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_media:read', 'admin_media:list', self::EMBED_GROUP])]
    public ?string $url = null;

    /**
     * Miniature d'une image ou couverture d'une vidéo, null sans miniature ou à la corbeille
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_media:read', 'admin_media:list', self::EMBED_GROUP])]
    public ?string $thumbnailUrl = null;

    /**
     * Image de 1600 px de côté au plus, null pour une image déjà légère, un GIF, un autre fichier ou à la corbeille
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_media:read', 'admin_media:list', self::EMBED_GROUP])]
    public ?string $mediumUrl = null;

    /**
     * Dossiers de la racine au dossier du média, vide à la racine
     * @var AdminMediaFolderPathItem[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_media:read', 'admin_media:list'])]
    public array $folderPath = [];

    #[ApiProperty(required: true)]
    #[Groups(['admin_media:read', 'admin_media:list', self::EMBED_GROUP])]
    public bool $trashed = false;

    #[ApiProperty(required: true)]
    #[Groups(['admin_media:read', 'admin_media:list'])]
    public ?string $trashedAt = null;

    /**
     * Nombre de pages, de FAQ et de carrousels qui l'affichent, un média utilisé ne peut pas être supprimé
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_media:read', 'admin_media:list'])]
    public int $usageCount = 0;

    /**
     * Titre et texte alternatif de chaque langue du site, dans l'ordre des langues
     * @var AdminMediaTranslation[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_media:read'])]
    public array $translations = [];

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_media:read', 'admin_media:list'])]
    public ?AdminAuthor $author = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_media:read', 'admin_media:list'])]
    public ?string $createdAt = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_media:read', 'admin_media:list'])]
    public ?string $updatedAt = null;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_media:read', 'admin_media:list'])]
    public ?Permissions $permissions = null;

    /**
     * Empreinte de la date, du dossier, de la corbeille et des traductions
     * @return string|null
     */
    public function getVersion(): ?string
    {
        return json_encode(
            [
                $this->updatedAt,
                array_map(fn(AdminMediaFolderPathItem $item) => $item->id, $this->folderPath),
                $this->trashedAt,
                $this->getTranslationsFingerprint('title', 'alt'),
            ],
            JSON_THROW_ON_ERROR,
        );
    }
}
