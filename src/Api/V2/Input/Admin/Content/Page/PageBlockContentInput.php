<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Contenu d'un bloc en écriture : translations (texte), faq (FAQ), category (listing) ou carousel (carrousel)
 * selon son type
 */

namespace App\Api\V2\Input\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Resource\Admin\Content\Carousel\AdminCarousel;
use App\Api\V2\Resource\Admin\Content\Faq\AdminFaq;
use App\Enum\Admin\Content\Page\PageCategory;

final class PageBlockContentInput
{
    /**
     * Bloc texte : Markdown de chaque langue du site
     * @var PageBlockTextInput[]|null
     */
    public ?array $translations = null;

    /**
     * Bloc FAQ : FAQ affichée, par son IRI
     */
    public ?AdminFaq $faq = null;

    /**
     * Bloc listing : catégorie des pages listées
     */
    #[ApiProperty(extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageCategory::class])]
    public ?string $category = null;

    /**
     * Bloc carrousel : carrousel affiché, par son IRI
     */
    public ?AdminCarousel $carousel = null;
}
