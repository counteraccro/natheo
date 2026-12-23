<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : email envoyé par le CMS
 */

namespace App\Api\V2\Resource\Admin\System\Mail;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Concurrency\VersionedResourceInterface;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Exception\PreconditionFailedException;
use App\Api\V2\Filter\Admin\AdminOrderFilter;
use App\Api\V2\Filter\Admin\SearchFilter;
use App\Api\V2\Input\Admin\System\Mail\UpdateMailInput;
use App\Api\V2\Metadata\AcceptLanguageParameter;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\LocaleParameter;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Output\Admin\System\Mail\AdminMailKeyWord;
use App\Api\V2\Output\Admin\System\Mail\AdminMailTranslation;
use App\Api\V2\Resource\Admin\Trait\AdminTranslationsTrait;
use App\Api\V2\State\Processor\Admin\System\Mail\UpdateAdminMailProcessor;
use App\Api\V2\State\Provider\Admin\System\Mail\AdminMailCollectionProvider;
use App\Api\V2\State\Provider\Admin\System\Mail\AdminMailProvider;
use App\Enum\Admin\Module\CoreModuleId;
use App\Enum\Admin\System\Mail\MailKey;
use App\Enum\Admin\System\Mail\MailRecipient;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminMail',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::MAIL->value],
        normalizationContext: [
            'groups' => ['admin_mail:read', AdminMailTranslation::GROUP, AdminMailKeyWord::GROUP, Permissions::GROUP],
        ],
        operations: [
            new GetCollection(
                name: 'admin_mail_get_collection',
                uriTemplate: '/admin/mails',
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les emails envoyés par le CMS',
                    description: 'Titre et description dans la langue de l\'interface, recherche et tri sur ' .
                        'ces textes. La liste est fixe : le module ne crée ni ne supprime d\'email.',
                ),
                normalizationContext: ['groups' => ['admin_mail:list', Permissions::GROUP]],
                provider: AdminMailCollectionProvider::class,
                parameters: [
                    SearchFilter::PARAMETER => new QueryParameter(
                        filter: SearchFilter::class,
                        properties: ['title', 'description'],
                        description: 'Recherche dans le titre et la description, sans tenir compte de la casse',
                    ),
                    AdminOrderFilter::PARAMETER => new QueryParameter(
                        filter: AdminOrderFilter::class,
                        properties: ['id', 'title', 'updatedAt'],
                        description: 'Tri, order[id]=asc par défaut',
                    ),
                    new LocaleParameter(),
                    new AcceptLanguageParameter(),
                ],
            ),
            new Get(
                name: 'admin_mail_get',
                uriTemplate: '/admin/mails/{id}',
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(
                    summary: 'Un email',
                    description: 'Avec ses mots-clés et l\'objet et le texte de chaque langue.',
                ),
                provider: AdminMailProvider::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new Patch(
                name: 'admin_mail_patch',
                uriTemplate: '/admin/mails/{id}',
                requirements: ['id' => '\d+'],
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    PreconditionFailedException::class,
                    ValidationException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Modifie l\'objet et le texte d\'un email',
                    description: 'Une langue absente reste inchangée. Un mot-clé [[…]] qui n\'appartient pas à ' .
                        'l\'email est refusé. Un email qui contient le lien de choix du mot de passe est réservé ' .
                        'au super administrateur.',
                ),
                input: UpdateMailInput::class,
                provider: AdminMailProvider::class,
                processor: UpdateAdminMailProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
        ],
    ),
]
final class AdminMail implements VersionedResourceInterface
{
    use AdminTranslationsTrait;

    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_mail:read', 'admin_mail:list'])]
    public int $id = 0;

    #[ApiProperty(required: true, extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MailKey::class])]
    #[Groups(['admin_mail:read', 'admin_mail:list'])]
    public string $key = '';

    /**
     * Nom de l'email dans la langue de l'interface
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_mail:read', 'admin_mail:list'])]
    public string $title = '';

    /**
     * Quand l'email part, dans la langue de l'interface
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_mail:read', 'admin_mail:list'])]
    public string $description = '';

    /**
     * À qui part l'email
     */
    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MailRecipient::class],
        ),
    ]
    #[Groups(['admin_mail:read', 'admin_mail:list'])]
    public string $recipients = '';

    /**
     * Mots-clés utilisables dans l'objet et le texte
     * @var AdminMailKeyWord[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_mail:read'])]
    public array $keyWords = [];

    /**
     * Objet et texte de chaque langue du site, dans l'ordre des langues
     * @var AdminMailTranslation[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_mail:read'])]
    public array $translations = [];

    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_mail:read', 'admin_mail:list'])]
    public ?Permissions $permissions = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_mail:read', 'admin_mail:list'])]
    public ?string $updatedAt = null;

    /**
     * Empreinte de la date et du contenu : la date, à la seconde, ne suffit pas à distinguer deux écritures
     * @return string|null
     */
    public function getVersion(): ?string
    {
        return json_encode(
            [$this->updatedAt, $this->getTranslationsFingerprint('title', 'content')],
            JSON_THROW_ON_ERROR,
        );
    }
}
