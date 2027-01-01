<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : sauvegarde automatique du contenu d'une page
 */

namespace App\Api\V2\Resource\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\ConflictException;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Filter\Admin\IdentifierFilter;
use App\Api\V2\Input\Admin\Content\Page\CreatePageRevisionInput;
use App\Api\V2\Metadata\AcceptLanguageParameter;
use App\Api\V2\Metadata\LocaleParameter;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Content\Page\AdminPageBlock;
use App\Api\V2\Output\Admin\Content\Page\AdminPageContentTrait;
use App\Api\V2\Output\Admin\Content\Page\AdminPageMenu;
use App\Api\V2\Output\Admin\Content\Page\AdminPageTag;
use App\Api\V2\Output\Admin\Content\Page\AdminPageTranslation;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\State\Processor\Admin\Content\Page\CreateAdminPageRevisionProcessor;
use App\Api\V2\State\Provider\Admin\Content\Page\AdminPageRevisionProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminPageRevision',
        extraProperties: [
            OperationSecurityMetadataFactory::MODULE => CoreModuleId::PAGE->value,
            OperationSecurityMetadataFactory::FRONT_ALLOWED => true,
        ],
        normalizationContext: ['groups' => self::READ_GROUPS],
        operations: [
            new GetCollection(
                name: 'admin_page_revision_get_collection',
                uriTemplate: '/admin/page_revisions',
                paginationEnabled: false,
                errors: [NotFoundException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les sauvegardes automatiques d\'une page',
                    description: 'Date et auteur, les plus récentes en premier. Sans page, les sauvegardes de la ' .
                        'page pas encore créée de l\'utilisateur : une seule création en cours par utilisateur, ' .
                        'celle abandonnée reste proposée à la suivante.',
                ),
                normalizationContext: ['groups' => ['admin_page_revision:list', AdminAuthor::GROUP]],
                provider: AdminPageRevisionProvider::class,
                parameters: [
                    'page' => new QueryParameter(
                        filter: IdentifierFilter::class,
                        property: 'page',
                        description: 'Identifiant de la page',
                    ),
                    new LocaleParameter(),
                    new AcceptLanguageParameter(),
                ],
            ),
            new Get(
                name: 'admin_page_revision_get',
                uriTemplate: '/admin/page_revisions/{id}',
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(
                    summary: 'Une sauvegarde automatique',
                    description: 'Avec le contenu de la page tel qu\'il a été sauvegardé.',
                ),
                provider: AdminPageRevisionProvider::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new Post(
                name: 'admin_page_revision_post',
                uriTemplate: '/admin/page_revisions',
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    ConflictException::class,
                    ValidationException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Sauvegarde le contenu d\'une page en cours de modification',
                    description: 'Le contenu peut être incomplet. Les 50 dernières sauvegardes sont gardées, par ' .
                        'page ou, pour une page pas encore créée, par utilisateur ; toutes celles de l\'utilisateur ' .
                        'sans page, création abandonnée comprise, sont rattachées à la page qu\'il crée. 409 pour une page archivée ou en attente de validation pour un ' .
                        'contributeur.',
                ),
                normalizationContext: ['groups' => ['admin_page_revision:list', AdminAuthor::GROUP]],
                input: CreatePageRevisionInput::class,
                processor: CreateAdminPageRevisionProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
        ],
    ),
]
final class AdminPageRevision
{
    use AdminPageContentTrait;

    /**
     * Groupes de sérialisation de la lecture d'une révision
     * @var string[]
     */
    public const array READ_GROUPS = [
        'admin_page_revision:read',
        'admin_page_revision:list',
        AdminAuthor::GROUP,
        AdminPageTranslation::GROUP,
        AdminPageTranslation::GROUP_METAS,
        AdminPageMenu::GROUP,
        AdminPageTag::GROUP,
        AdminPageBlock::GROUP,
    ];

    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_page_revision:list'])]
    public int $id = 0;

    /**
     * Page sauvegardée par son IRI, null pour une page pas encore créée
     */
    #[ApiProperty(required: true, readableLink: false)]
    #[Groups(['admin_page_revision:list'])]
    public ?AdminPage $page = null;

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_page_revision:list'])]
    public ?AdminAuthor $author = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_page_revision:list'])]
    public ?string $createdAt = null;
}
