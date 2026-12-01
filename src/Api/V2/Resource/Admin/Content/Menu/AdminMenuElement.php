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
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\V2\Concurrency\VersionedResourceInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Metadata\AcceptLanguageParameter;
use App\Api\V2\Metadata\LocaleParameter;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Content\Menu\AdminMenuElementPage;
use App\Api\V2\Output\Admin\Content\Menu\AdminMenuElementTranslation;
use App\Api\V2\Output\Admin\Content\Page\AdminPageTranslation;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\Trait\AdminTranslationsTrait;
use App\Api\V2\State\Provider\Admin\Content\Menu\AdminMenuElementProvider;
use App\Enum\Admin\Content\Menu\MenuLinkTarget;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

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
     * Élément masqué sur le site, ses sous-éléments avec lui
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_menu_element:read', 'admin_menu:read'])]
    public bool $disabled = false;

    #[
        ApiProperty(
            required: true,
            schema: [
                'type' => 'string',
                'enum' => [MenuLinkTarget::LINK_TARGET_SELF->value, MenuLinkTarget::LINK_TARGET_BLANK->value],
            ],
        ),
    ]
    #[Groups(['admin_menu_element:read', 'admin_menu:read'])]
    public string $target = MenuLinkTarget::LINK_TARGET_SELF->value;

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
     * Page liée, null pour un lien externe
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_menu_element:read', 'admin_menu:read'])]
    public ?AdminMenuElementPage $page = null;

    /**
     * ETag de l'élément dans l'arbre, à envoyer dans If-Match sans relire l'élément
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_menu:read'])]
    public ?string $version = null;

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
                $this->page?->id,
                $this->getTranslationsFingerprint('label', 'url'),
            ],
            JSON_THROW_ON_ERROR,
        );
    }
}
