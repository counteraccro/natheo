<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : page
 */

namespace App\Api\V2\Resource\Admin\Content\Page;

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
use App\Api\V2\Filter\Admin\PageSlugFilter;
use App\Api\V2\Filter\Admin\PageStatusFilter;
use App\Api\V2\Filter\Admin\PageValidationFilter;
use App\Api\V2\Filter\Admin\SearchFilter;
use App\Api\V2\Filter\Admin\StatusFilter;
use App\Api\V2\Input\Admin\Content\Page\CreatePageInput;
use App\Api\V2\Input\Admin\Content\Page\UpdatePageInput;
use App\Api\V2\Metadata\AcceptLanguageParameter;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\LocaleParameter;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Content\Page\AdminPageBlock;
use App\Api\V2\Output\Admin\Content\Page\AdminPageCan;
use App\Api\V2\Output\Admin\Content\Page\AdminPageComments;
use App\Api\V2\Output\Admin\Content\Page\AdminPageLink;
use App\Api\V2\Output\Admin\Content\Page\AdminPageMenu;
use App\Api\V2\Output\Admin\Content\Page\AdminPageTag;
use App\Api\V2\Output\Admin\Content\Page\AdminPageTranslation;
use App\Api\V2\Output\Admin\Content\Page\AdminPageValidationState;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\State\Processor\Admin\Content\Page\CreateAdminPageProcessor;
use App\Api\V2\State\Processor\Admin\Content\Page\DeleteAdminPageProcessor;
use App\Api\V2\State\Processor\Admin\Content\Page\UpdateAdminPageProcessor;
use App\Api\V2\State\Provider\Admin\Content\Page\AdminPageCollectionProvider;
use App\Api\V2\State\Provider\Admin\Content\Page\AdminPageProvider;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageRender;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Content\Menu\MenuPageLock;
use App\Enum\Admin\Content\Page\PageValidationStatus;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminPage',
        normalizationContext: ['groups' => self::READ_GROUPS],
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::PAGE->value],
        operations: [
            new GetCollection(
                name: 'admin_page_get_collection',
                uriTemplate: '/admin/pages',
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les pages',
                    description: 'Titre dans la langue de contenu, état, traductions, tags, menus et compteurs.',
                ),
                normalizationContext: [
                    'groups' => [
                        'admin_page:list',
                        Permissions::GROUP,
                        AdminAuthor::GROUP,
                        AdminPageTranslation::GROUP,
                        AdminPageMenu::GROUP,
                        AdminPageTag::GROUP,
                    ],
                ],
                provider: AdminPageCollectionProvider::class,
                parameters: [
                    SearchFilter::PARAMETER => new QueryParameter(
                        filter: SearchFilter::class,
                        properties: ['title'],
                        description: 'Recherche dans le titre, sans tenir compte de la casse',
                    ),
                    AdminOrderFilter::PARAMETER => new QueryParameter(
                        filter: AdminOrderFilter::class,
                        properties: ['id', 'title', 'status', 'updatedAt'],
                        description: 'Tri, order[id]=desc par défaut',
                    ),
                    StatusFilter::PARAMETER => new QueryParameter(
                        filter: StatusFilter::class,
                        property: 'disabled',
                        description: 'Pages actives ou désactivées',
                    ),
                    AuthorFilter::PARAMETER => new QueryParameter(
                        filter: AuthorFilter::class,
                        property: 'author',
                        description: 'Pages de l\'utilisateur de la session',
                    ),
                    PageStatusFilter::PARAMETER => new QueryParameter(
                        filter: PageStatusFilter::class,
                        property: 'status',
                        description: 'Statut de publication',
                    ),
                    PageValidationFilter::PARAMETER => new QueryParameter(
                        filter: PageValidationFilter::class,
                        property: 'validationStatus',
                        description: 'État de la validation',
                    ),
                    PageSlugFilter::PARAMETER => new QueryParameter(
                        filter: PageSlugFilter::class,
                        property: 'translations',
                        description: 'Slug exact dans la langue de contenu, sans tenir compte de la casse : au plus ' .
                            'une page',
                    ),
                    new LocaleParameter(),
                    new AcceptLanguageParameter(),
                ],
            ),
            new Get(
                name: 'admin_page_get',
                uriTemplate: '/admin/pages/{id}',
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(
                    summary: 'Une page',
                    description: 'Version enregistrée de la page, la version en ligne pour une page publiée : son ' .
                        'brouillon a sa propre ressource. can donne les actions de publication permises, links ' .
                        'les adresses en ligne et d\'aperçu de chaque langue.',
                ),
                provider: AdminPageProvider::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new Post(
                name: 'admin_page_post',
                uriTemplate: '/admin/pages',
                errors: [ForbiddenException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Crée une page',
                    description: 'La page est créée en brouillon, au nom de l\'utilisateur. category, render et le ' .
                        'titre et le slug de chaque langue sont requis ; l\'auteur et le copyright vides sont ' .
                        'préremplis.',
                ),
                input: CreatePageInput::class,
                processor: CreateAdminPageProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new Patch(
                name: 'admin_page_patch',
                uriTemplate: '/admin/pages/{id}',
                requirements: ['id' => '\d+'],
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    PreconditionFailedException::class,
                    ConflictException::class,
                    ValidationException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Modifie une page',
                    description: 'Un champ absent reste inchangé. Le contenu d\'une page publiée passe par son ' .
                        'brouillon (409). disabled, landingPage: true (page publiée et active, l\'ancienne landing ' .
                        'page perd ce statut) et status: archived s\'appliquent à toute page ; une page archivée ou ' .
                        'en attente de validation pour un contributeur refuse tout (409).',
                ),
                input: UpdatePageInput::class,
                provider: AdminPageProvider::class,
                processor: UpdateAdminPageProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new Delete(
                name: 'admin_page_delete',
                uriTemplate: '/admin/pages/{id}',
                requirements: ['id' => '\d+'],
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    PreconditionFailedException::class,
                    ConflictException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Supprime une page',
                    description: 'Refusé en 409 pour la landing page et pour une page vers laquelle mène un ' .
                        'élément de menu. Ses commentaires sont supprimés avec elle.',
                ),
                provider: AdminPageProvider::class,
                processor: DeleteAdminPageProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
        ],
    ),
]
final class AdminPage implements VersionedResourceInterface
{
    /**
     * Groupes de sérialisation de la lecture d'une page
     * @var string[]
     */
    public const array READ_GROUPS = [
        'admin_page:read',
        Permissions::GROUP,
        AdminAuthor::GROUP,
        AdminPageTranslation::GROUP,
        AdminPageTranslation::GROUP_METAS,
        AdminPageMenu::GROUP,
        AdminPageTag::GROUP,
        AdminPageBlock::GROUP,
    ];

    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_page:read', 'admin_page:list'])]
    public int $id = 0;

    /**
     * Titre dans la langue de contenu, à défaut dans la langue par défaut du site
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_page:read', 'admin_page:list'])]
    public string $title = '';

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageStatus::class],
        ),
    ]
    #[Groups(['admin_page:read', 'admin_page:list'])]
    public string $status = '';

    #[ApiProperty(required: true)]
    #[Groups(['admin_page:read', 'admin_page:list'])]
    public bool $disabled = false;

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageValidationStatus::class],
        ),
    ]
    #[Groups(['admin_page:read', 'admin_page:list'])]
    public string $validationStatus = '';

    /**
     * Auteur, date et motif de la soumission ou du refus en cours
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_page:read'])]
    public ?AdminPageValidationState $validation = null;

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageCategory::class],
        ),
    ]
    #[Groups(['admin_page:read', 'admin_page:list'])]
    public string $category = '';

    /**
     * Mise en page, qui fixe le nombre d'emplacements des blocs
     */
    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageRender::class],
        ),
    ]
    #[Groups(['admin_page:read'])]
    public string $render = '';

    #[ApiProperty(required: true)]
    #[Groups(['admin_page:read', 'admin_page:list'])]
    public bool $landingPage = false;

    /**
     * Adresse de l'image d'en-tête
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_page:read'])]
    public ?string $headerImage = null;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_page:read'])]
    public ?AdminPageComments $comments = null;

    /**
     * Titre et slug de chaque langue du site, dans l'ordre des langues, avec les métas dans la lecture d'une page
     * @var AdminPageTranslation[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_page:read', 'admin_page:list'])]
    public array $translations = [];

    /**
     * Blocs triés par emplacement
     * @var AdminPageBlock[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_page:read'])]
    public array $blocks = [];

    /**
     * @var AdminPageTag[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_page:read', 'admin_page:list'])]
    public array $tags = [];

    /**
     * Menus affichés par la page
     * @var AdminPageMenu[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_page:read', 'admin_page:list'])]
    public array $menus = [];

    /**
     * La page publiée a un brouillon en cours
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_page:read', 'admin_page:list'])]
    public bool $hasDraft = false;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_page:read', 'admin_page:list'])]
    public ?AdminAuthor $author = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_page:read'])]
    public ?string $createdAt = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_page:read', 'admin_page:list'])]
    public ?string $updatedAt = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_page:read', 'admin_page:list'])]
    public int $readCount = 0;

    #[ApiProperty(required: true)]
    #[Groups(['admin_page:read', 'admin_page:list'])]
    public int $commentCount = 0;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_page:read', 'admin_page:list'])]
    public ?Permissions $permissions = null;

    /**
     * Slug de MenuPageLock : raison pour laquelle l'utilisateur ne peut pas changer les menus de la page, null s'il
     * le peut
     */
    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MenuPageLock::class],
        ),
    ]
    #[Groups(['admin_page:read', 'admin_page:list'])]
    public ?string $menuLock = null;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_page:read'])]
    public ?AdminPageCan $can = null;

    /**
     * Adresses sur le site public, une par traduction
     * @var AdminPageLink[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_page:read'])]
    public array $links = [];

    /**
     * Empreinte du contenu et de l'état, sans les compteurs ni les droits : une lecture de la page sur le site ne
     * bloque pas le formulaire
     * @return string|null
     */
    public function getVersion(): ?string
    {
        return json_encode(
            [
                $this->status,
                $this->disabled,
                $this->validation,
                $this->category,
                $this->render,
                $this->landingPage,
                $this->headerImage,
                $this->comments,
                $this->translations,
                $this->blocks,
                array_map(fn(AdminPageTag $tag) => $tag->id, $this->tags),
                array_map(fn(AdminPageMenu $menu) => $menu->id, $this->menus),
                $this->hasDraft,
            ],
            JSON_THROW_ON_ERROR,
        );
    }
}
