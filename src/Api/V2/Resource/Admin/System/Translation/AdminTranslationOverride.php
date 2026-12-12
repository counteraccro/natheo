<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : modification d'une traduction, supprimée pour revenir à la valeur livrée
 */

namespace App\Api\V2\Resource\Admin\System\Translation;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Link;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\State\Processor\Admin\System\Translation\DeleteAdminTranslationOverrideProcessor;
use App\Api\V2\State\Provider\Admin\System\Translation\AdminTranslationOverrideProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminTranslationOverride',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::TRANSLATION->value],
        normalizationContext: ['groups' => ['admin_translation_override:read', AdminAuthor::GROUP]],
        operations: [
            new Get(
                name: 'admin_translation_override_get',
                uriTemplate: '/admin/translation_sets/{domain}/{locale}/overrides/{key}',
                uriVariables: [
                    'domain' => new Link(
                        fromClass: AdminTranslationOverride::class,
                        identifiers: ['domain'],
                        compositeIdentifier: false,
                    ),
                    'locale' => new Link(
                        fromClass: AdminTranslationOverride::class,
                        identifiers: ['locale'],
                        compositeIdentifier: false,
                    ),
                    'key' => new Link(
                        fromClass: AdminTranslationOverride::class,
                        identifiers: ['key'],
                        compositeIdentifier: false,
                    ),
                ],
                requirements: ['domain' => '[a-z0-9_]+', 'locale' => '[a-z]{2}', 'key' => '[^/]+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(summary: 'La modification d\'une traduction'),
                provider: AdminTranslationOverrideProvider::class,
            ),
            new Delete(
                name: 'admin_translation_override_delete',
                uriTemplate: '/admin/translation_sets/{domain}/{locale}/overrides/{key}',
                uriVariables: [
                    'domain' => new Link(
                        fromClass: AdminTranslationOverride::class,
                        identifiers: ['domain'],
                        compositeIdentifier: false,
                    ),
                    'locale' => new Link(
                        fromClass: AdminTranslationOverride::class,
                        identifiers: ['locale'],
                        compositeIdentifier: false,
                    ),
                    'key' => new Link(
                        fromClass: AdminTranslationOverride::class,
                        identifiers: ['key'],
                        compositeIdentifier: false,
                    ),
                ],
                requirements: ['domain' => '[a-z0-9_]+', 'locale' => '[a-z]{2}', 'key' => '[^/]+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(
                    summary: 'Supprime la modification d\'une traduction',
                    description: 'La valeur livrée est de nouveau servie. Supprime aussi une modification ' .
                        'orpheline.',
                ),
                provider: AdminTranslationOverrideProvider::class,
                processor: DeleteAdminTranslationOverrideProcessor::class,
            ),
        ],
    ),
]
final class AdminTranslationOverride
{
    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_translation_override:read'])]
    public string $domain = '';

    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_translation_override:read'])]
    public string $locale = '';

    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_translation_override:read'])]
    public string $key = '';

    #[ApiProperty(required: true)]
    #[Groups(['admin_translation_override:read'])]
    public string $value = '';

    #[ApiProperty(required: true)]
    #[Groups(['admin_translation_override:read'])]
    public ?string $updatedAt = null;

    /**
     * Auteur de la modification, null une fois supprimé
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_translation_override:read'])]
    public ?AdminAuthor $updatedBy = null;
}
