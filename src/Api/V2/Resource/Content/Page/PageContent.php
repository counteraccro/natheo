<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 : bloc de contenu d'une page publiée
 */

namespace App\Api\V2\Resource\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Metadata\AcceptLanguageParameter;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\LocaleParameter;
use App\Api\V2\Output\Content\Page\CarouselContent;
use App\Api\V2\Output\Content\Page\FaqContent;
use App\Api\V2\Output\Content\Page\ListingContent;
use App\Api\V2\Output\Content\Page\TextContent;
use App\Api\V2\State\Provider\Content\Page\PageContentProvider;
use App\Enum\Admin\Content\Page\PageContentType;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        operations: [
            new Get(
                name: 'page_content_get',
                uriTemplate: '/page_contents/{id}',
                errors: [NotFoundException::class, ValidationException::class],
                requirements: ['id' => '\d+'],
                openapi: new OpenApiOperation(
                    summary: 'Le rendu d\'un bloc : HTML (text), questions (faq), catégorie à lister (listing) ou images (carousel)',
                ),
                normalizationContext: ['groups' => ['page_content:read']],
                security: "is_granted('ROLE_READ_API')",
                provider: PageContentProvider::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
        ],
    ),
]
final class PageContent
{
    #[ApiProperty(identifier: true, required: true)]
    #[Groups(['page_content:read', 'page:read'])]
    public int $id = 0;

    /**
     * Type de bloc : text, faq, listing, carousel
     */
    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageContentType::class],
        ),
    ]
    #[Groups(['page_content:read', 'page:read'])]
    public string $type = '';

    /**
     * Emplacement du bloc dans la disposition de la page
     */
    #[ApiProperty(required: true)]
    #[Groups(['page_content:read', 'page:read'])]
    public int $position = 0;

    /**
     * Selon le type du bloc : TextContent (text), FaqContent (faq), ListingContent (listing) ou CarouselContent
     * (carousel)
     */
    #[ApiProperty(genId: false, required: true)]
    #[Groups(['page_content:read'])]
    public TextContent|FaqContent|ListingContent|CarouselContent|null $content = null;
}
