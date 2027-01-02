<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : carrousel, avec ses images et leurs légendes
 */

namespace App\Api\V2\Resource\Admin\Content\Carousel;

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
use App\Api\V2\Input\Admin\Content\Carousel\CreateCarouselInput;
use App\Api\V2\Input\Admin\Content\Carousel\UpdateCarouselInput;
use App\Api\V2\Metadata\AcceptLanguageParameter;
use App\Api\V2\Metadata\LocaleParameter;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Output\Admin\Content\Carousel\AdminCarouselCaption;
use App\Api\V2\Output\Admin\Content\Carousel\AdminCarouselImage;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Output\Admin\Global\AdminTitleTranslation;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\Trait\AdminTranslationsTrait;
use App\Api\V2\State\Processor\Admin\Content\Carousel\CreateAdminCarouselProcessor;
use App\Api\V2\State\Processor\Admin\Content\Carousel\DeleteAdminCarouselProcessor;
use App\Api\V2\State\Processor\Admin\Content\Carousel\UpdateAdminCarouselProcessor;
use App\Api\V2\State\Provider\Admin\Content\Carousel\AdminCarouselCollectionProvider;
use App\Api\V2\State\Provider\Admin\Content\Carousel\AdminCarouselProvider;
use App\Api\V2\Resource\Admin\Content\Media\AdminMedia;
use App\Enum\Admin\Content\Carousel\CarouselFormat;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminCarousel',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::CAROUSEL->value],
        normalizationContext: [
            'groups' => [
                'admin_carousel:read',
                Permissions::GROUP,
                AdminAuthor::GROUP,
                AdminTitleTranslation::GROUP,
                AdminCarouselImage::GROUP,
                AdminMedia::EMBED_GROUP,
            ],
        ],
        operations: [
            new GetCollection(
                name: 'admin_carousel_get_collection',
                uriTemplate: '/admin/carousels',
                extraProperties: [OperationSecurityMetadataFactory::FRONT_ALLOWED => true],
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les carrousels',
                    description: 'Titre, recherche et tri par titre dans la langue de contenu, nombre d\'images et aperçu des premières.',
                ),
                normalizationContext: ['groups' => ['admin_carousel:list', Permissions::GROUP, AdminAuthor::GROUP]],
                provider: AdminCarouselCollectionProvider::class,
                parameters: [
                    SearchFilter::PARAMETER => new QueryParameter(
                        filter: SearchFilter::class,
                        properties: ['title'],
                        description: 'Recherche dans le titre, sans tenir compte de la casse',
                    ),
                    AdminOrderFilter::PARAMETER => new QueryParameter(
                        filter: AdminOrderFilter::class,
                        properties: ['id', 'title', 'createdAt', 'updatedAt'],
                        description: 'Tri, order[id]=desc par défaut',
                    ),
                    StatusFilter::PARAMETER => new QueryParameter(
                        filter: StatusFilter::class,
                        property: 'disabled',
                        description: 'Carrousels actifs ou désactivés',
                    ),
                    AuthorFilter::PARAMETER => new QueryParameter(
                        filter: AuthorFilter::class,
                        property: 'author',
                        description: 'Carrousels de l\'utilisateur de la session',
                    ),
                    new LocaleParameter(),
                    new AcceptLanguageParameter(),
                ],
            ),
            new Get(
                name: 'admin_carousel_get',
                uriTemplate: '/admin/carousels/{id}',
                extraProperties: [OperationSecurityMetadataFactory::FRONT_ALLOWED => true],
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(
                    summary: 'Un carrousel',
                    description: 'Avec ses images dans l\'ordre d\'affichage et leurs légendes.',
                ),
                provider: AdminCarouselProvider::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new Post(
                name: 'admin_carousel_post',
                uriTemplate: '/admin/carousels',
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Crée un carrousel',
                    description: 'Titre exigé dans chaque langue. Les images viennent de la médiathèque, chacune une seule fois.',
                ),
                input: CreateCarouselInput::class,
                processor: CreateAdminCarouselProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new Patch(
                name: 'admin_carousel_patch',
                uriTemplate: '/admin/carousels/{id}',
                requirements: ['id' => '\d+'],
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    PreconditionFailedException::class,
                    ValidationException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Modifie un carrousel',
                    description: 'Un champ absent reste inchangé ; images remplace la liste précédente, dans l\'ordre reçu.',
                ),
                input: UpdateCarouselInput::class,
                provider: AdminCarouselProvider::class,
                processor: UpdateAdminCarouselProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new Delete(
                name: 'admin_carousel_delete',
                uriTemplate: '/admin/carousels/{id}',
                requirements: ['id' => '\d+'],
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    PreconditionFailedException::class,
                    ConflictException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Supprime un carrousel',
                    description: 'Refusé en 409 tant qu\'une page, son brouillon ou une FAQ l\'affiche. Ses images restent dans la médiathèque.',
                ),
                provider: AdminCarouselProvider::class,
                processor: DeleteAdminCarouselProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
        ],
    ),
]
final class AdminCarousel implements VersionedResourceInterface
{
    use AdminTranslationsTrait;

    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_carousel:read', 'admin_carousel:list'])]
    public int $id = 0;

    /**
     * Titre dans la langue de contenu, à défaut dans la langue par défaut du site
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_carousel:read', 'admin_carousel:list'])]
    public string $title = '';

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => CarouselFormat::class],
        ),
    ]
    #[Groups(['admin_carousel:read', 'admin_carousel:list'])]
    public string $format = '';

    #[ApiProperty(required: true)]
    #[Groups(['admin_carousel:read', 'admin_carousel:list'])]
    public bool $disabled = false;

    /**
     * Titre de chaque langue du site, dans l'ordre des langues
     * @var AdminTitleTranslation[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_carousel:read'])]
    public array $translations = [];

    #[ApiProperty(required: true)]
    #[Groups(['admin_carousel:read', 'admin_carousel:list'])]
    public int $imageCount = 0;

    /**
     * Nombre d'images hors corbeille, les seules affichées sur le site
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_carousel:read', 'admin_carousel:list'])]
    public int $visibleImageCount = 0;

    /**
     * Nombre de pages qui l'affichent, brouillons compris ; un carrousel affiché ne peut pas être supprimé
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_carousel:read', 'admin_carousel:list'])]
    public int $pageCount = 0;

    /**
     * Nombre de FAQ dont une réponse l'affiche ; un carrousel affiché ne peut pas être supprimé
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_carousel:read', 'admin_carousel:list'])]
    public int $faqCount = 0;

    /**
     * Miniatures des premières images, sans celles à la corbeille
     * @var string[]
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_carousel:list'])]
    public array $previewUrls = [];

    /**
     * Images dans l'ordre d'affichage
     * @var AdminCarouselImage[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_carousel:read'])]
    public array $images = [];

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_carousel:read', 'admin_carousel:list'])]
    public ?AdminAuthor $author = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_carousel:read', 'admin_carousel:list'])]
    public ?string $createdAt = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_carousel:read', 'admin_carousel:list'])]
    public ?string $updatedAt = null;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_carousel:read', 'admin_carousel:list'])]
    public ?Permissions $permissions = null;

    /**
     * Empreinte du format, du statut, des titres, des images et de leurs légendes
     * @return string|null
     */
    public function getVersion(): ?string
    {
        return json_encode(
            [
                $this->format,
                $this->disabled,
                $this->getTranslationsFingerprint('title'),
                array_map(
                    fn(AdminCarouselImage $image) => [
                        $image->media->id,
                        array_map(
                            fn(AdminCarouselCaption $text) => [$text->locale, $text->caption],
                            $image->translations,
                        ),
                    ],
                    $this->images,
                ),
            ],
            JSON_THROW_ON_ERROR,
        );
    }
}
