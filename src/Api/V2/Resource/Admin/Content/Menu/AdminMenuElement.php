<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : élément de menu
 */

namespace App\Api\V2\Resource\Admin\Content\Menu;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Concurrency\VersionedResourceInterface;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Exception\PreconditionFailedException;
use App\Api\V2\Input\Admin\Content\Menu\CreateMenuElementInput;
use App\Api\V2\Input\Admin\Content\Menu\UpdateMenuElementInput;
use App\Api\V2\Metadata\AcceptLanguageParameter;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\LocaleParameter;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Content\Menu\AdminMenuElementPage;
use App\Api\V2\Output\Admin\Content\Menu\AdminMenuElementTranslation;
use App\Api\V2\Output\Admin\Content\Page\AdminPageTranslation;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\Trait\AdminTranslationsTrait;
use App\Api\V2\State\Processor\Admin\Content\Menu\CreateAdminMenuElementProcessor;
use App\Api\V2\State\Processor\Admin\Content\Menu\DeleteAdminMenuElementProcessor;
use App\Api\V2\State\Processor\Admin\Content\Menu\UpdateAdminMenuElementProcessor;
use App\Api\V2\State\Provider\Admin\Content\Menu\AdminMenuElementProvider;
use App\Enum\Admin\Content\Menu\MenuElementLink;
use App\Enum\Admin\Content\Menu\MenuLinkTarget;
use App\Enum\Admin\Content\Menu\MenuType;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;

#[
    ApiResource(
        shortName: 'AdminMenuElement',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::MENU->value],
        normalizationContext: [
            'groups' => [
                'admin_menu_element:read',
                Permissions::GROUP,
                AdminMenuElementTranslation::GROUP,
                AdminMenuElementPage::GROUP,
                AdminPageTranslation::GROUP,
            ],
        ],
        operations: [
            new Get(
                name: 'admin_menu_element_get',
                uriTemplate: '/admin/menu_elements/{id}',
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(
                    summary: 'Un élément de menu',
                    description: 'Les éléments d\'un menu se lisent avec le menu.',
                ),
                provider: AdminMenuElementProvider::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new Post(
                name: 'admin_menu_element_post',
                uriTemplate: '/admin/menu_elements',
                read: false,
                errors: [ForbiddenException::class, NotFoundException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Crée un élément de menu',
                    description: 'Ajouté en dernière position de son parent. Libellé exigé dans chaque langue ; link ' .
                        'choisit la destination : page (page exigée), url (lien externe exigé dans chaque ' .
                        'langue) ou none (aucun lien, titre de ses sous-éléments).',
                ),
                input: CreateMenuElementInput::class,
                processor: CreateAdminMenuElementProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new Patch(
                name: 'admin_menu_element_patch',
                uriTemplate: '/admin/menu_elements/{id}',
                requirements: ['id' => '\d+'],
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    PreconditionFailedException::class,
                    ValidationException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Modifie un élément de menu',
                    description: 'Un champ absent reste inchangé. parent déplace l\'élément sous un autre élément ' .
                        'du même menu (null pour le premier niveau), jamais sous lui-même ni sous un de ses ' .
                        'descendants ; position le place parmi les éléments du même parent. disabled ne change ' .
                        'pas l\'état des sous-éléments.',
                ),
                input: UpdateMenuElementInput::class,
                provider: AdminMenuElementProvider::class,
                processor: UpdateAdminMenuElementProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new Delete(
                name: 'admin_menu_element_delete',
                uriTemplate: '/admin/menu_elements/{id}',
                requirements: ['id' => '\d+'],
                errors: [ForbiddenException::class, NotFoundException::class, PreconditionFailedException::class],
                openapi: new OpenApiOperation(
                    summary: 'Supprime un élément de menu',
                    description: 'Ses sous-éléments sont supprimés avec lui.',
                ),
                provider: AdminMenuElementProvider::class,
                processor: DeleteAdminMenuElementProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
        ],
    ),
]
final class AdminMenuElement implements VersionedResourceInterface
{
    use AdminTranslationsTrait;

    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_menu_element:read', 'admin_menu:read'])]
    public int $id = 0;

    /**
     * Menu de l'élément, par son IRI
     */
    #[ApiProperty(required: true, readableLink: false)]
    #[Groups(['admin_menu_element:read'])]
    public ?AdminMenu $menu = null;

    /**
     * Élément parent, par son IRI, null au premier niveau
     */
    #[ApiProperty(required: true, readableLink: false)]
    #[Groups(['admin_menu_element:read'])]
    public ?AdminMenuElement $parent = null;

    /**
     * Position parmi les éléments du même parent, à partir de 1
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_menu_element:read', 'admin_menu:read'])]
    public int $position = 0;

    /**
     * Élément masqué sur le site, ses sous-éléments avec lui sans que leur propre état change
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_menu_element:read', 'admin_menu:read'])]
    public bool $disabled = false;

    #[
        ApiProperty(
            required: true,
            extraProperties: [
                EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MenuLinkTarget::class,
                EnumSlugPropertyMetadataFactory::EXTRA_VALUES => true,
            ],
        ),
    ]
    #[Groups(['admin_menu_element:read', 'admin_menu:read'])]
    public string $target = MenuLinkTarget::LINK_TARGET_SELF->value;

    /**
     * Mise en page du sous-menu d'un élément de premier niveau d'un menu du haut de page, null pour celle du menu
     */
    #[
        ApiProperty(
            required: true,
            extraProperties: [
                EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MenuType::class,
                EnumSlugPropertyMetadataFactory::EXTRA_CASES => 'getElementLayouts',
            ],
        ),
    ]
    #[Groups(['admin_menu_element:read', 'admin_menu:read'])]
    public ?string $layout = null;

    /**
     * Destination : page, url (lien externe par langue) ou none (aucun lien, titre de ses sous-éléments)
     */
    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MenuElementLink::class],
        ),
    ]
    #[Groups(['admin_menu_element:read', 'admin_menu:read'])]
    public string $link = 'url';

    /**
     * Libellé dans la langue de contenu, à défaut dans la langue par défaut du site
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_menu_element:read', 'admin_menu:read'])]
    public string $label = '';

    /**
     * Libellé et lien externe de chaque langue du site, dans l'ordre des langues
     * @var AdminMenuElementTranslation[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_menu_element:read', 'admin_menu:read'])]
    public array $translations = [];

    /**
     * Page liée, null quand link ne vaut pas page
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_menu_element:read', 'admin_menu:read'])]
    public ?AdminMenuElementPage $page = null;

    /**
     * ETag de l'élément dans l'arbre, à envoyer dans If-Match sans relire l'élément ; nommé autrement que
     * getVersion(), que le sérialiseur lirait à sa place
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_menu:read'])]
    #[SerializedName('version')]
    public ?string $etag = null;

    /**
     * Sous-éléments triés
     * @var AdminMenuElement[]
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_menu:read'])]
    public array $children = [];

    /**
     * Droits du menu
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_menu_element:read'])]
    public ?Permissions $permissions = null;

    /**
     * Empreinte des champs de l'élément, position et parent compris
     * @return string|null
     */
    public function getVersion(): ?string
    {
        return json_encode(
            [
                $this->position,
                $this->parent?->id,
                $this->disabled,
                $this->target,
                $this->layout,
                $this->page?->id,
                $this->getTranslationsFingerprint('label', 'url'),
            ],
            JSON_THROW_ON_ERROR,
        );
    }
}
