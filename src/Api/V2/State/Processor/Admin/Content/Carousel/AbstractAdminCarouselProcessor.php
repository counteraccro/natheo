<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Base des processors des carrousels
 */

namespace App\Api\V2\State\Processor\Admin\Content\Carousel;

use App\Api\V2\Input\Admin\Content\Carousel\CarouselImageInput;
use App\Api\V2\Input\Admin\Global\TitleTranslationInput;
use App\Api\V2\Resource\Admin\Content\Carousel\AdminCarousel;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Api\V2\State\Provider\Admin\Content\Carousel\AdminCarouselProvider;
use App\Service\Api\Admin\Content\Carousel\ApiAdminCarouselService;
use Symfony\Component\Translation\TranslatableMessage;

use function Symfony\Component\Translation\t;

/**
 * @template T1
 * @template T2
 * @extends AbstractAdminProcessor<T1, T2>
 */
abstract class AbstractAdminCarouselProcessor extends AbstractAdminProcessor
{
    public function __construct(
        protected readonly ApiAdminCarouselService $carouselService,
        protected readonly AdminCarouselProvider $carouselProvider,
    ) {}

    /**
     * @return TranslatableMessage
     */
    protected function getForbiddenMessage(): TranslatableMessage
    {
        return t('carousel.error.forbidden', domain: 'carousel');
    }

    /**
     * Titres indexés par langue
     * @param TitleTranslationInput[]|null $translations
     * @return array<string, string>
     */
    protected function toTitles(?array $translations): array
    {
        return array_column($translations ?? [], 'title', 'locale');
    }

    /**
     * Images dans l'ordre reçu, légendes indexées par langue
     * @param CarouselImageInput[] $images
     * @return array<int, array{media: int, captions: array<string, string>}>
     */
    protected function toImages(array $images): array
    {
        return array_map(
            fn(CarouselImageInput $image) => [
                'media' => (int) $image->media?->id,
                'captions' => array_map(strval(...), array_column($image->translations, 'caption', 'locale')),
            ],
            array_values($images),
        );
    }

    /**
     * @param mixed $resource
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        return $resource instanceof AdminCarousel
            ? $resource->getTranslationValue($this->carouselService->getDefaultLocale(), 'title') ?? $resource->title
            : null;
    }
}
