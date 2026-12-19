<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : domaine de traduction de l'interface et son avancement par langue
 */

namespace App\Api\V2\Resource\Admin\System\Translation;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\System\Translation\AdminTranslationLocaleStatistic;
use App\Api\V2\State\Provider\Admin\System\Translation\AdminTranslationDomainCollectionProvider;
use App\Api\V2\State\Provider\Admin\System\Translation\AdminTranslationDomainProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminTranslationDomain',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::TRANSLATION->value],
        normalizationContext: ['groups' => ['admin_translation_domain:read', AdminTranslationLocaleStatistic::GROUP]],
        operations: [
            new GetCollection(
                name: 'admin_translation_domain_get_collection',
                uriTemplate: '/admin/translation_domains',
                paginationEnabled: false,
                errors: [],
                openapi: new OpenApiOperation(
                    summary: 'Les domaines de traduction modifiables',
                    description: 'Domaines servis par l\'API, rangés par nom, avec pour chaque langue le nombre de ' .
                        'clés, de clés à traduire, de clés modifiées et de modifications orphelines.',
                ),
                provider: AdminTranslationDomainCollectionProvider::class,
            ),
            new Get(
                name: 'admin_translation_domain_get',
                uriTemplate: '/admin/translation_domains/{domain}',
                requirements: ['domain' => '[a-z0-9_]+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(summary: 'Un domaine de traduction et son avancement par langue'),
                provider: AdminTranslationDomainProvider::class,
            ),
        ],
    ),
]
final class AdminTranslationDomain
{
    /**
     * Nom du domaine (nom du fichier de traduction sans suffixe ni langue)
     */
    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_translation_domain:read'])]
    public string $domain = '';

    /**
     * Compteurs de chaque langue du site, dans l'ordre des langues
     * @var AdminTranslationLocaleStatistic[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_translation_domain:read'])]
    public array $locales = [];
}
