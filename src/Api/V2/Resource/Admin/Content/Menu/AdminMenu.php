<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : menu
 */

namespace App\Api\V2\Resource\Admin\Content\Menu;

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
use App\Api\V2\Filter\Admin\SearchFilter;
use App\Api\V2\Filter\Admin\StatusFilter;
use App\Api\V2\Filter\MenuPositionFilter;
use App\Api\V2\Input\Admin\Content\Menu\CreateMenuInput;
use App\Api\V2\Input\Admin\Content\Menu\UpdateMenuInput;
use App\Api\V2\Metadata\AcceptLanguageParameter;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\LocaleParameter;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Content\Menu\AdminMenuElementPage;
use App\Api\V2\Output\Admin\Content\Menu\AdminMenuElementTranslation;
use App\Api\V2\Output\Admin\Content\Menu\AdminMenuMovedPage;
use App\Api\V2\Output\Admin\Content\Menu\AdminMenuPage;
use App\Api\V2\Output\Admin\Content\Page\AdminPageMenu;
use App\Api\V2\Output\Admin\Content\Page\AdminPageTranslation;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\State\Processor\Admin\Content\Menu\CreateAdminMenuProcessor;
use App\Api\V2\State\Processor\Admin\Content\Menu\DeleteAdminMenuProcessor;
use App\Api\V2\State\Processor\Admin\Content\Menu\UpdateAdminMenuProcessor;
use App\Api\V2\State\Provider\Admin\Content\Menu\AdminMenuCollectionProvider;
use App\Api\V2\State\Provider\Admin\Content\Menu\AdminMenuProvider;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminMenu',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::MENU->value],
        normalizationContext: ['groups' => self::READ_GROUPS],
        operations: [
            new GetCollection(
                name: 'admin_menu_get_collection',
                uriTemplate: '/admin/menus',
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les menus',
                    description: 'Nom, position, type, nombre d\'éléments et de pages qui les affichent.',
                ),
                normalizationContext: ['groups' => ['admin_menu:list', Permissions::GROUP, AdminAuthor::GROUP]],
                provider: AdminMenuCollectionProvider::class,
                parameters: [
                    SearchFilter::PARAMETER => new QueryParameter(
                        filter: SearchFilter::class,
                        properties: ['name'],
                        description: 'Recherche dans le nom, sans tenir compte de la casse',
                    ),
                    AdminOrderFilter::PARAMETER => new QueryParameter(
                        filter: AdminOrderFilter::class,
                        properties: ['id', 'name', 'position', 'createdAt', 'updatedAt'],
                        description: 'Tri, order[id]=desc par défaut',
                    ),
                    StatusFilter::PARAMETER => new QueryParameter(
                        filter: StatusFilter::class,
                        property: 'disabled',
                        description: 'Menus actifs ou désactivés',
                    ),
                    AuthorFilter::PARAMETER => new QueryParameter(
                        filter: AuthorFilter::class,
                        property: 'author',
                        description: 'Menus de l\'utilisateur de la session',
                    ),
                    'position' => new QueryParameter(
                        filter: MenuPositionFilter::class,
                        property: 'position',
                        description: 'Position du menu',
                    ),
                    new LocaleParameter(),
                    new AcceptLanguageParameter(),
                ],
            ),
            new Get(
                name: 'admin_menu_get',
                uriTemplate: '/admin/menus/{id}',
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(
                    summary: 'Un menu',
                    description: 'Avec l\'arbre complet de ses éléments et les pages qui l\'affichent.',
                ),
                provider: AdminMenuProvider::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new Post(
                name: 'admin_menu_post',
                uriTemplate: '/admin/menus',
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Crée un menu',
                    description: 'Le menu est créé sans élément. defaultMenu retire le défaut des autres menus ' .
                        'de la position.',
                ),
                input: CreateMenuInput::class,
                processor: CreateAdminMenuProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new Patch(
                name: 'admin_menu_patch',
                uriTemplate: '/admin/menus/{id}',
                requirements: ['id' => '\d+'],
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    PreconditionFailedException::class,
                    ConflictException::class,
                    ValidationException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Modifie un menu',
                    description: 'Un champ absent reste inchangé. Le type doit exister pour la position ; le menu ' .
                        'par défaut ne se désactive pas (409). pages est la liste complète des pages qui ' .
                        'affichent le menu : une page ajoutée quitte l\'autre menu de la même position (movedPages), ' .
                        'un menu désactivé ne reçoit pas de nouvelle page (409). Les éléments ont leurs propres ' .
                        'opérations.',
                ),
                normalizationContext: [
                    'groups' => [
                        ...self::READ_GROUPS,
                        'admin_menu:moved',
                        AdminMenuMovedPage::GROUP,
                        AdminPageMenu::GROUP,
                    ],
                ],
                input: UpdateMenuInput::class,
                provider: AdminMenuProvider::class,
                processor: UpdateAdminMenuProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new Delete(
                name: 'admin_menu_delete',
                uriTemplate: '/admin/menus/{id}',
                requirements: ['id' => '\d+'],
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    PreconditionFailedException::class,
                    ConflictException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Supprime un menu',
                    description: 'Refusé en 409 pour le menu par défaut et tant qu\'une page en ligne l\'affiche. ' .
                        'Ses éléments sont supprimés avec lui.',
                ),
                provider: AdminMenuProvider::class,
                processor: DeleteAdminMenuProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
        ],
    ),
]
final class AdminMenu implements VersionedResourceInterface
{
    /**
     * Groupes de sérialisation de la lecture d'un menu
     * @var string[]
     */
    public const array READ_GROUPS = [
        'admin_menu:read',
        Permissions::GROUP,
        AdminAuthor::GROUP,
        AdminMenuPage::GROUP,
        AdminMenuElementTranslation::GROUP,
        AdminMenuElementPage::GROUP,
        AdminPageTranslation::GROUP,
    ];

    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_menu:read', 'admin_menu:list'])]
    public int $id = 0;

    #[ApiProperty(required: true)]
    #[Groups(['admin_menu:read', 'admin_menu:list'])]
    public string $name = '';

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MenuPosition::class],
        ),
    ]
    #[Groups(['admin_menu:read', 'admin_menu:list'])]
    public string $position = '';

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MenuType::class],
        ),
    ]
    #[Groups(['admin_menu:read', 'admin_menu:list'])]
    public string $type = '';

    /**
     * Menu affiché par les pages qui n'ont pas de menu à cette position ; il ne se désactive pas et ne se supprime pas
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_menu:read', 'admin_menu:list'])]
    public bool $defaultMenu = false;

    #[ApiProperty(required: true)]
    #[Groups(['admin_menu:read', 'admin_menu:list'])]
    public bool $disabled = false;

    /**
     * Nombre d'éléments, sous-éléments compris
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_menu:read', 'admin_menu:list'])]
    public int $elementCount = 0;

    /**
     * Nombre de pages qui l'affichent
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_menu:read', 'admin_menu:list'])]
    public int $pageCount = 0;

    /**
     * Pages qui l'affichent
     * @var AdminMenuPage[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_menu:read'])]
    public array $pages = [];

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_menu:read', 'admin_menu:list'])]
    public ?AdminAuthor $author = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_menu:read', 'admin_menu:list'])]
    public ?string $createdAt = null;

    /**
     * Date de la dernière écriture dans le menu, éléments compris
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_menu:read', 'admin_menu:list'])]
    public ?string $updatedAt = null;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_menu:read', 'admin_menu:list'])]
    public ?Permissions $permissions = null;

    /**
     * Éléments de premier niveau triés, chacun avec ses sous-éléments
     * @var AdminMenuElement[]
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_menu:read'])]
    public array $elements = [];

    /**
     * Pages du menu qui ont quitté un autre menu de la même position lors de la modification
     * @var AdminMenuMovedPage[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_menu:moved'])]
    public array $movedPages = [];

    /**
     * Empreinte des champs propres du menu et de ses pages, sans l'arbre : une écriture dans un élément ne bloque
     * pas le formulaire du menu ouvert ailleurs
     * @return string|null
     */
    public function getVersion(): ?string
    {
        $pageIds = array_map(fn(AdminMenuPage $page) => $page->id, $this->pages);
        sort($pageIds);
        return json_encode(
            [$this->name, $this->position, $this->type, $this->defaultMenu, $this->disabled, $pageIds],
            JSON_THROW_ON_ERROR,
        );
    }
}
