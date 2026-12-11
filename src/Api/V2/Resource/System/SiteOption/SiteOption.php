<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Ressource API v2 : option système publique, lue par le site public
 */

namespace App\Api\V2\Resource\System\SiteOption;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Metadata\AcceptLanguageParameter;
use App\Api\V2\Metadata\LocaleParameter;
use App\Api\V2\State\Provider\System\SiteOption\SiteOptionCollectionProvider;
use App\Api\V2\State\Provider\System\SiteOption\SiteOptionProvider;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        operations: [
            new Get(
                name: 'site_option_get',
                uriTemplate: '/site_options/{key}',
                errors: [NotFoundException::class, ValidationException::class],
                openapi: new OpenApiOperation(summary: 'Une option publique du site par sa clé'),
                normalizationContext: ['groups' => ['site_option:read']],
                security: "is_granted('ROLE_READ_API')",
                provider: SiteOptionProvider::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new GetCollection(
                name: 'site_option_get_collection',
                uriTemplate: '/site_options',
                paginationEnabled: false,
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(summary: 'Les options publiques du site'),
                normalizationContext: ['groups' => ['site_option:list']],
                security: "is_granted('ROLE_READ_API')",
                provider: SiteOptionCollectionProvider::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
        ],
    ),
]
final readonly class SiteOption
{
    public function __construct(
        /**
         * Clé de l'option (site_name, comments_open…)
         */
        #[ApiProperty(required: true, identifier: true)] #[
            Groups(['site_option:read', 'site_option:list']),
        ]
        public string $key,
        /**
         * Booléen pour les options oui / non, chaîne sinon ; texte dans la langue demandée pour une option traduisible
         */
        #[ApiProperty(required: true)] #[Groups(['site_option:read', 'site_option:list'])] public bool|string $value,
    ) {}
}
