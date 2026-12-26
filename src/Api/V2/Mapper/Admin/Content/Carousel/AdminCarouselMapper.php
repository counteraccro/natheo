<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Conversion d'un carrousel en ressource AdminCarousel
 */

namespace App\Api\V2\Mapper\Admin\Content\Carousel;

use App\Api\V2\Mapper\Admin\AdminTranslationMapper;
use App\Api\V2\Output\Admin\Content\Carousel\AdminCarouselCaption;
use App\Api\V2\Output\Admin\Content\Carousel\AdminCarouselImage;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Output\Admin\Global\AdminTitleTranslation;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\Content\Carousel\AdminCarousel;
use App\Api\V2\Resource\Admin\Content\Media\AdminMedia;
use App\Entity\Admin\Content\Carousel\Carousel;
use App\Entity\Admin\Content\Carousel\CarouselImage;

final readonly class AdminCarouselMapper
{
    /**
     * @param string[] $locales langues du site
     * @param string $locale langue de contenu
     * @param string $defaultLocale langue par défaut du site
     */
    public function __construct(private array $locales, private string $locale, private string $defaultLocale) {}

    /**
     * Ressource complète, avec le titre de chaque langue et les images
     * @param Carousel $carousel
     * @param AdminCarouselImage[] $images
     * @param int $pageCount
     * @param int $faqCount
     * @param Permissions $permissions
     * @return AdminCarousel
     */
    public function map(
        Carousel $carousel,
        array $images,
        int $pageCount,
        int $faqCount,
        Permissions $permissions,
    ): AdminCarousel {
        $user = $carousel->getUser();
        $resource = $this->mapSummary(
            $carousel,
            $carousel->getCarouselTranslationByLocale($this->locale, $this->defaultLocale)?->getTitle(),
            count($images),
            count(array_filter($images, fn(AdminCarouselImage $image) => !$image->media->trashed)),
            $pageCount,
            $faqCount,
            [],
            $user === null ? null : new AdminAuthor((int) $user->getId(), (string) $user->getLogin()),
            $permissions,
        );
        $resource->translations = AdminTranslationMapper::inSiteOrder(
            $this->locales,
            $carousel->getCarouselTranslations(),
            fn($translation, string $locale) => new AdminTitleTranslation($locale, (string) $translation->getTitle()),
        );
        $resource->images = $images;
        return $resource;
    }

    /**
     * Ressource d'une collection, titre, compteurs et auteur lus par la requête
     * @param Carousel $carousel
     * @param string|null $title
     * @param int $imageCount
     * @param int $visibleImageCount
     * @param int $pageCount
     * @param int $faqCount
     * @param string[] $previewUrls
     * @param AdminAuthor|null $author
     * @param Permissions $permissions
     * @return AdminCarousel
     */
    public function mapSummary(
        Carousel $carousel,
        ?string $title,
        int $imageCount,
        int $visibleImageCount,
        int $pageCount,
        int $faqCount,
        array $previewUrls,
        ?AdminAuthor $author,
        Permissions $permissions,
    ): AdminCarousel {
        $resource = new AdminCarousel();
        $resource->id = (int) $carousel->getId();
        $resource->title = (string) $title;
        $resource->format = (string) $carousel->getFormat()?->getSlug();
        $resource->disabled = $carousel->isDisabled();
        $resource->imageCount = $imageCount;
        $resource->visibleImageCount = $visibleImageCount;
        $resource->pageCount = $pageCount;
        $resource->faqCount = $faqCount;
        $resource->previewUrls = $previewUrls;
        $resource->author = $author;
        $resource->createdAt = $carousel->getCreatedAt()?->format(\DateTimeInterface::ATOM);
        $resource->updatedAt = $carousel->getUpdateAt()?->format(\DateTimeInterface::ATOM);
        $resource->permissions = $permissions;
        return $resource;
    }

    /**
     * Image d'un carrousel, avec une légende par langue du site
     * @param CarouselImage $image
     * @param AdminMedia $media
     * @return AdminCarouselImage
     */
    public function mapImage(CarouselImage $image, AdminMedia $media): AdminCarouselImage
    {
        $captions = [];
        foreach ($image->getCarouselImageTranslations() as $translation) {
            $captions[$translation->getLocale()] = $translation->getCaption();
        }
        return new AdminCarouselImage(
            $media,
            array_map(
                fn(string $locale) => new AdminCarouselCaption($locale, $captions[$locale] ?? null),
                array_values($this->locales),
            ),
        );
    }
}
