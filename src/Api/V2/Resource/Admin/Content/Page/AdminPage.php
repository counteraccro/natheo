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
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Filter\Admin\AdminOrderFilter;
use App\Api\V2\Filter\Admin\SearchFilter;
use App\Api\V2\Metadata\AcceptLanguageParameter;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\LocaleParameter;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Content\Page\AdminPageMenu;
use App\Api\V2\Output\Admin\Content\Page\AdminPageTranslation;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\State\Provider\Admin\Content\Page\AdminPageCollectionProvider;
use App\Api\V2\State\Provider\Admin\Content\Page\AdminPageProvider;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Content\Menu\MenuPageLock;
use App\Enum\Admin\Content\Page\PageValidationStatus;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminPage',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::PAGE->value],
        operations: [
            new GetCollection(
                name: 'admin_page_get_collection',
                uriTemplate: '/admin/pages',
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les pages',
                    description: 'Titre dans la langue de contenu, état, traductions et menus affichés par la page.',
                ),
                normalizationContext: [
                    'groups' => [
                        'admin_page:list',
                        Permissions::GROUP,
                        AdminPageTranslation::GROUP,
                        AdminPageMenu::GROUP,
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
                        properties: ['id', 'title', 'updatedAt'],
                        description: 'Tri, order[id]=desc par défaut',
                    ),
                    new LocaleParameter(),
                    new AcceptLanguageParameter(),
                ],
            ),
            new NotExposed(
                uriTemplate: '/admin/pages/{id}',
                requirements: ['id' => '\d+'],
                provider: AdminPageProvider::class,
            ),
        ],
    ),
]
final class AdminPage
{
    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_page:list'])]
    public int $id = 0;

    /**
     * Titre dans la langue de contenu, à défaut dans la langue par défaut du site
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_page:list'])]
    public string $title = '';

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageStatus::class],
        ),
    ]
    #[Groups(['admin_page:list'])]
    public string $status = '';

    #[ApiProperty(required: true)]
    #[Groups(['admin_page:list'])]
    public bool $disabled = false;

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageValidationStatus::class],
        ),
    ]
    #[Groups(['admin_page:list'])]
    public string $validationStatus = '';

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageCategory::class],
        ),
    ]
    #[Groups(['admin_page:list'])]
    public string $category = '';

    /**
     * Titre et slug de chaque langue du site, dans l'ordre des langues
     * @var AdminPageTranslation[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_page:list'])]
    public array $translations = [];

    /**
     * Menus affichés par la page
     * @var AdminPageMenu[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_page:list'])]
    public array $menus = [];

    #[ApiProperty(required: true)]
    #[Groups(['admin_page:list'])]
    public ?string $updatedAt = null;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_page:list'])]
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
    #[Groups(['admin_page:list'])]
    public ?string $menuLock = null;
}
