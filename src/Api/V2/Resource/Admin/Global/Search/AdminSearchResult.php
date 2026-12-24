<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : résultat de la recherche globale
 */

namespace App\Api\V2\Resource\Admin\Global\Search;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Filter\Admin\GlobalSearchTermFilter;
use App\Api\V2\Filter\Admin\GlobalSearchTypeFilter;
use App\Api\V2\Metadata\AcceptLanguageParameter;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\LocaleParameter;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\State\Provider\Admin\Global\Search\AdminSearchResultProvider;
use App\Enum\Admin\Global\GlobalSearchEntity;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

// Adresse des éléments, sans lecture d'un résultat seul
#[
    ApiResource(
        shortName: 'AdminSearchResult',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::GLOBAL_SEARCH->value],
        normalizationContext: ['groups' => ['admin_search_result:list', AdminAuthor::GROUP]],
        operations: [
            new GetCollection(
                name: 'admin_search_result_get_collection',
                uriTemplate: '/admin/search_results',
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'La recherche globale',
                    description: 'Éléments d\'un type qui contiennent le terme, dans la langue de contenu, du plus ' .
                        'récemment modifié au plus ancien ; liste vide pour un type dont le module n\'est pas ' .
                        'visible. Textes bruts, sans Markdown ni HTML.',
                ),
                provider: AdminSearchResultProvider::class,
                parameters: [
                    GlobalSearchTermFilter::PARAMETER => new QueryParameter(
                        filter: GlobalSearchTermFilter::class,
                        property: 'title',
                        required: true,
                        description: 'Terme recherché, sans tenir compte de la casse',
                    ),
                    GlobalSearchTypeFilter::PARAMETER => new QueryParameter(
                        filter: GlobalSearchTypeFilter::class,
                        property: 'type',
                        required: true,
                        description: 'Type d\'éléments cherchés',
                    ),
                    new LocaleParameter(),
                    new AcceptLanguageParameter(),
                ],
            ),
            new NotExposed(uriTemplate: '/admin/search_results/{type}/{id}'),
        ],
    ),
]
final class AdminSearchResult
{
    /**
     * @param string $type slug de GlobalSearchEntity
     * @param int $id identifiant de l'élément
     * @param string $title titre, nom ou libellé
     * @param string[] $excerpts passages qui contiennent le terme, 3 au plus
     * @param AdminAuthor|null $author null sans auteur ou pour un auteur supprimé
     * @param string|null $image image d'en-tête, avatar ou vignette
     * @param string|null $createdAt
     * @param string|null $updatedAt
     * @param string|null $publicUrl adresse sur le site d'une page publiée
     */
    public function __construct(
        #[
            ApiProperty(
                required: true,
                identifier: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => GlobalSearchEntity::class],
            ),
        ]
        #[Groups(['admin_search_result:list'])] public string $type = '',
        #[ApiProperty(required: true, identifier: true)] #[Groups(['admin_search_result:list'])] public int $id = 0,
        #[ApiProperty(required: true)] #[Groups(['admin_search_result:list'])] public string $title = '',
        #[ApiProperty(required: true)] #[Groups(['admin_search_result:list'])] public array $excerpts = [],
        #[ApiProperty(required: true, genId: false)] #[
            Groups(['admin_search_result:list']),
        ]
        public ?AdminAuthor $author = null,
        #[ApiProperty(required: true)] #[Groups(['admin_search_result:list'])] public ?string $image = null,
        #[ApiProperty(required: true)] #[Groups(['admin_search_result:list'])] public ?string $createdAt = null,
        #[ApiProperty(required: true)] #[Groups(['admin_search_result:list'])] public ?string $updatedAt = null,
        #[ApiProperty(required: true)] #[Groups(['admin_search_result:list'])] public ?string $publicUrl = null,
    ) {}
}
