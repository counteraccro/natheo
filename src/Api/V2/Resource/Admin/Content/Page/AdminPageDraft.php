<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : brouillon d'une page publiée, désigné par l'identifiant de la page
 */

namespace App\Api\V2\Resource\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Put;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Concurrency\VersionedResourceInterface;
use App\Api\V2\Exception\ConflictException;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Exception\PreconditionFailedException;
use App\Api\V2\Input\Admin\Content\Page\PutPageDraftInput;
use App\Api\V2\Metadata\AcceptLanguageParameter;
use App\Api\V2\Metadata\LocaleParameter;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Content\Page\AdminPageBlock;
use App\Api\V2\Output\Admin\Content\Page\AdminPageContentTrait;
use App\Api\V2\Output\Admin\Content\Page\AdminPageMenu;
use App\Api\V2\Output\Admin\Content\Page\AdminPageTag;
use App\Api\V2\Output\Admin\Content\Page\AdminPageTranslation;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\State\Processor\Admin\Content\Page\DeleteAdminPageDraftProcessor;
use App\Api\V2\State\Processor\Admin\Content\Page\PutAdminPageDraftProcessor;
use App\Api\V2\State\Provider\Admin\Content\Page\AdminPageDraftProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminPageDraft',
        extraProperties: [
            OperationSecurityMetadataFactory::MODULE => CoreModuleId::PAGE->value,
            OperationSecurityMetadataFactory::FRONT_ALLOWED => true,
        ],
        normalizationContext: ['groups' => self::READ_GROUPS],
        operations: [
            new Get(
                name: 'admin_page_draft_get',
                uriTemplate: '/admin/page_drafts/{id}',
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(
                    summary: 'Le brouillon d\'une page publiée',
                    description: 'Contenu de la page tel qu\'il sera une fois le brouillon publié. 404 quand la ' .
                        'page n\'a pas de brouillon.',
                ),
                provider: AdminPageDraftProvider::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new Put(
                name: 'admin_page_draft_put',
                uriTemplate: '/admin/page_drafts/{id}',
                requirements: ['id' => '\d+'],
                allowCreate: true,
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    PreconditionFailedException::class,
                    ConflictException::class,
                    ValidationException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Crée ou remplace le brouillon d\'une page publiée',
                    description: 'Le contenu complet est envoyé ; la version en ligne reste inchangée. 409 pour ' .
                        'une page non publiée, archivée ou en attente de validation pour un contributeur.',
                ),
                input: PutPageDraftInput::class,
                provider: AdminPageDraftProvider::class,
                processor: PutAdminPageDraftProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new Delete(
                name: 'admin_page_draft_delete',
                uriTemplate: '/admin/page_drafts/{id}',
                requirements: ['id' => '\d+'],
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    PreconditionFailedException::class,
                    ConflictException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Abandonne le brouillon d\'une page',
                    description: 'La soumission à validation en cours est retirée avec lui.',
                ),
                provider: AdminPageDraftProvider::class,
                processor: DeleteAdminPageDraftProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
        ],
    ),
]
final class AdminPageDraft implements VersionedResourceInterface
{
    use AdminPageContentTrait;

    /**
     * Groupes de sérialisation de la lecture d'un brouillon
     * @var string[]
     */
    public const array READ_GROUPS = [
        'admin_page_draft:read',
        AdminAuthor::GROUP,
        AdminPageTranslation::GROUP,
        AdminPageTranslation::GROUP_METAS,
        AdminPageMenu::GROUP,
        AdminPageTag::GROUP,
        AdminPageBlock::GROUP,
    ];

    /**
     * Identifiant de la page
     */
    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_page_draft:read'])]
    public int $id = 0;

    /**
     * Titre du brouillon dans la langue de contenu, à défaut dans la langue par défaut du site
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_page_draft:read'])]
    public string $title = '';

    /**
     * Dernier utilisateur qui a enregistré le brouillon
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_page_draft:read'])]
    public ?AdminAuthor $author = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_page_draft:read'])]
    public ?string $createdAt = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_page_draft:read'])]
    public ?string $updatedAt = null;

    /**
     * Empreinte du contenu du brouillon
     * @return string|null
     */
    public function getVersion(): ?string
    {
        return json_encode($this->contentFingerprint(), JSON_THROW_ON_ERROR);
    }
}
