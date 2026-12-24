<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : traduction d'une clé dans une langue, valeur servie, livrée et de référence
 */

namespace App\Api\V2\Resource\Admin\System\Translation;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Filter\Admin\SearchFilter;
use App\Api\V2\Filter\Admin\TranslationMessageStateFilter;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\State\Provider\Admin\System\Translation\AdminTranslationMessageCollectionProvider;
use App\Api\V2\State\Provider\Admin\System\Translation\AdminTranslationMessageProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminTranslationMessage',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::TRANSLATION->value],
        normalizationContext: ['groups' => ['admin_translation_message:read', AdminAuthor::GROUP]],
        operations: [
            new GetCollection(
                name: 'admin_translation_message_get_collection',
                uriTemplate: '/admin/translation_sets/{domain}/{locale}/messages',
                uriVariables: [
                    'domain' => new Link(
                        fromClass: AdminTranslationMessage::class,
                        identifiers: ['domain'],
                        compositeIdentifier: false,
                    ),
                    'locale' => new Link(
                        fromClass: AdminTranslationMessage::class,
                        identifiers: ['locale'],
                        compositeIdentifier: false,
                    ),
                ],
                requirements: ['domain' => '[a-z0-9_]+', 'locale' => '[a-z]{2}'],
                errors: [NotFoundException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les traductions d\'un domaine dans une langue, clé par clé',
                    description: 'Dans l\'ordre du fichier de la langue de référence, puis les modifications ' .
                        'orphelines. Chaque clé donne la valeur servie, la valeur livrée, la valeur de référence ' .
                        'et les paramètres ICU à garder.',
                ),
                provider: AdminTranslationMessageCollectionProvider::class,
                parameters: [
                    SearchFilter::PARAMETER => new QueryParameter(
                        filter: SearchFilter::class,
                        properties: ['key', 'value', 'referenceValue'],
                        description: 'Recherche dans la clé, la valeur et la valeur de référence, sans tenir ' .
                            'compte de la casse',
                    ),
                    TranslationMessageStateFilter::PARAMETER => new QueryParameter(
                        filter: TranslationMessageStateFilter::class,
                        property: 'untranslated',
                        description: 'Clés à traduire, modifiées ou orphelines',
                    ),
                ],
            ),
            new Get(
                name: 'admin_translation_message_get',
                uriTemplate: '/admin/translation_sets/{domain}/{locale}/messages/{key}',
                uriVariables: [
                    'domain' => new Link(
                        fromClass: AdminTranslationMessage::class,
                        identifiers: ['domain'],
                        compositeIdentifier: false,
                    ),
                    'locale' => new Link(
                        fromClass: AdminTranslationMessage::class,
                        identifiers: ['locale'],
                        compositeIdentifier: false,
                    ),
                    'key' => new Link(
                        fromClass: AdminTranslationMessage::class,
                        identifiers: ['key'],
                        compositeIdentifier: false,
                    ),
                ],
                requirements: ['domain' => '[a-z0-9_]+', 'locale' => '[a-z]{2}', 'key' => '[^/]+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(summary: 'La traduction d\'une clé dans une langue'),
                provider: AdminTranslationMessageProvider::class,
            ),
        ],
    ),
]
final class AdminTranslationMessage
{
    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_translation_message:read'])]
    public string $domain = '';

    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_translation_message:read'])]
    public string $locale = '';

    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_translation_message:read'])]
    public string $key = '';

    /**
     * Valeur servie, null tant que la clé n'est pas traduite
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_translation_message:read'])]
    public ?string $value = null;

    /**
     * Valeur des fichiers livrés, null si elle n'y est pas traduite
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_translation_message:read'])]
    public ?string $sourceValue = null;

    /**
     * Valeur servie dans la langue de référence, null pour une orpheline
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_translation_message:read'])]
    public ?string $referenceValue = null;

    /**
     * Paramètres ICU que la valeur doit garder
     * @var string[]
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_translation_message:read'])]
    public array $parameters = [];

    #[ApiProperty(required: true)]
    #[Groups(['admin_translation_message:read'])]
    public bool $untranslated = false;

    /**
     * Valeur modifiée depuis le back-office
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_translation_message:read'])]
    public bool $overridden = false;

    /**
     * Modification d'une clé qui n'existe plus dans les fichiers livrés, affichée nulle part
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_translation_message:read'])]
    public bool $orphan = false;

    /**
     * Date de la modification, null sans modification
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_translation_message:read'])]
    public ?string $updatedAt = null;

    /**
     * Auteur de la modification, null sans modification ou une fois supprimé
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_translation_message:read'])]
    public ?AdminAuthor $updatedBy = null;
}
