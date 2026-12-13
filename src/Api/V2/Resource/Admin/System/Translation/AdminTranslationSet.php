<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : traductions d'un domaine dans une langue, modifiées en un seul lot
 */

namespace App\Api\V2\Resource\Admin\System\Translation;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Link;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Concurrency\VersionedResourceInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Exception\PreconditionFailedException;
use App\Api\V2\Input\Admin\System\Translation\UpdateTranslationSetInput;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Processor\Admin\System\Translation\UpdateAdminTranslationSetProcessor;
use App\Api\V2\State\Provider\Admin\System\Translation\AdminTranslationSetProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminTranslationSet',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::TRANSLATION->value],
        normalizationContext: ['groups' => ['admin_translation_set:read']],
        operations: [
            new Get(
                name: 'admin_translation_set_get',
                uriTemplate: '/admin/translation_sets/{domain}/{locale}',
                uriVariables: [
                    'domain' => new Link(
                        fromClass: AdminTranslationSet::class,
                        identifiers: ['domain'],
                        compositeIdentifier: false,
                    ),
                    'locale' => new Link(
                        fromClass: AdminTranslationSet::class,
                        identifiers: ['locale'],
                        compositeIdentifier: false,
                    ),
                ],
                requirements: ['domain' => '[a-z0-9_]+', 'locale' => '[a-z]{2}'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(
                    summary: 'Les traductions d\'un domaine dans une langue',
                    description: 'Compteurs du domaine dans la langue. L\'ETag change à chaque modification ' .
                        'enregistrée pour ce domaine et cette langue.',
                ),
                provider: AdminTranslationSetProvider::class,
            ),
            new Patch(
                name: 'admin_translation_set_patch',
                uriTemplate: '/admin/translation_sets/{domain}/{locale}',
                uriVariables: [
                    'domain' => new Link(
                        fromClass: AdminTranslationSet::class,
                        identifiers: ['domain'],
                        compositeIdentifier: false,
                    ),
                    'locale' => new Link(
                        fromClass: AdminTranslationSet::class,
                        identifiers: ['locale'],
                        compositeIdentifier: false,
                    ),
                ],
                requirements: ['domain' => '[a-z0-9_]+', 'locale' => '[a-z]{2}'],
                errors: [NotFoundException::class, PreconditionFailedException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Modifie des traductions d\'un domaine dans une langue',
                    description: 'Toutes les valeurs sont enregistrées, ou aucune si l\'une est refusée (422 sur ' .
                        'messages[n].key ou messages[n].value). Une valeur doit être non vide, un message ICU ' .
                        'valide et garder les paramètres de la valeur livrée en langue de référence. Une valeur ' .
                        'identique à la valeur livrée retire la modification. Les fichiers livrés ne sont jamais ' .
                        'écrits.',
                ),
                input: UpdateTranslationSetInput::class,
                provider: AdminTranslationSetProvider::class,
                processor: UpdateAdminTranslationSetProcessor::class,
            ),
        ],
    ),
]
final class AdminTranslationSet implements VersionedResourceInterface
{
    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_translation_set:read'])]
    public string $domain = '';

    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_translation_set:read'])]
    public string $locale = '';

    /**
     * Langue des fichiers d'origine : ses clés sont celles du domaine, ses valeurs servent de référence
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_translation_set:read'])]
    public string $referenceLocale = '';

    /**
     * Clés du domaine
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_translation_set:read'])]
    public int $total = 0;

    /**
     * Clés sans valeur dans la langue
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_translation_set:read'])]
    public int $untranslated = 0;

    /**
     * Clés modifiées depuis le back-office
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_translation_set:read'])]
    public int $overridden = 0;

    /**
     * Modifications de clés qui n'existent plus dans les fichiers livrés
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_translation_set:read'])]
    public int $orphan = 0;

    /**
     * Date de la dernière modification, null sans modification
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_translation_set:read'])]
    public ?string $updatedAt = null;

    /**
     * Empreinte des modifications du domaine dans la langue
     */
    #[ApiProperty(readable: false, writable: false)]
    public string $fingerprint = '';

    /**
     * @return string|null
     */
    public function getVersion(): ?string
    {
        return $this->fingerprint;
    }
}
