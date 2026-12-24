<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Valide ValidCarouselInput, messages du domaine carousel rattachés au champ en erreur
 */

namespace App\Api\V2\Validator\Admin\Content\Carousel;

use App\Api\V2\Input\Admin\Content\Carousel\CarouselCaptionInput;
use App\Api\V2\Input\Admin\Content\Carousel\CarouselImageInput;
use App\Api\V2\Input\Admin\Content\Carousel\CreateCarouselInput;
use App\Api\V2\Input\Admin\Content\Carousel\UpdateCarouselInput;
use App\Api\V2\Input\Admin\Global\TitleTranslationInput;
use App\Api\V2\Output\Admin\Content\Carousel\AdminCarouselImage;
use App\Api\V2\Resource\Admin\Content\Carousel\AdminCarousel;
use App\Api\V2\Validator\AbstractTranslatedInputValidator;
use App\Enum\Admin\Content\Carousel\CarouselFormat;
use App\Enum\Admin\Content\Media\MediaType;
use App\Service\Api\Admin\Content\Carousel\ApiAdminCarouselService;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

use function Symfony\Component\Translation\t;

final class ValidCarouselInputValidator extends AbstractTranslatedInputValidator
{
    /**
     * Longueur maximale d'un titre ou d'une légende
     * @var int
     */
    private const int TEXT_MAX_LENGTH = 255;

    public function __construct(
        private readonly ApiAdminCarouselService $carouselService,
        private readonly RequestStack $requestStack,
    ) {}

    /**
     * @param mixed $value
     * @param Constraint $constraint
     * @return void
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!($constraint instanceof ValidCarouselInput)) {
            throw new UnexpectedTypeException($constraint, ValidCarouselInput::class);
        }
        if (!($value instanceof CreateCarouselInput) && !($value instanceof UpdateCarouselInput)) {
            return;
        }

        if ($value->format !== null && CarouselFormat::tryFromSlug($value->format) === null) {
            $this->addViolation(t('carousel.error.format', domain: 'carousel'), 'format');
        }
        $this->validateTitles(array_values($value->translations ?? []), $value instanceof CreateCarouselInput);
        $this->validateImages(array_values($value->images ?? []));
    }

    /**
     * @param TitleTranslationInput[] $translations
     * @param bool $allRequired chaque langue du site exigée
     * @return void
     */
    private function validateTitles(array $translations, bool $allRequired): void
    {
        $seen = $this->validateLocales($translations, 'translations');
        foreach ($translations as $i => $translation) {
            $title = trim($translation->title);
            if ($title === '') {
                $this->addViolation(
                    t('carousel.error.title_blank', domain: 'carousel'),
                    'translations[' . $i . '].title',
                );
            } elseif (mb_strlen($title) > self::TEXT_MAX_LENGTH) {
                $this->addViolation(
                    t('carousel.error.title_length', domain: 'carousel'),
                    'translations[' . $i . '].title',
                );
            }
        }

        $missing = array_diff($this->carouselService->getLocales(), $seen);
        if ($allRequired && $missing !== []) {
            $this->addViolation(
                t('carousel.error.translations_required', ['{locales}' => implode(', ', $missing)], 'carousel'),
                'translations',
            );
        }
    }

    /**
     * @param CarouselImageInput[] $images
     * @return void
     */
    private function validateImages(array $images): void
    {
        $max = ApiAdminCarouselService::MAX_IMAGES;
        if (count($images) > $max) {
            $this->addViolation(t('carousel.error.images_max', ['{max}' => $max], 'carousel'), 'images');
            return;
        }

        $kept = $this->getPreviousMediaIds();
        $seen = [];
        foreach ($images as $i => $image) {
            $path = 'images[' . $i . ']';
            $media = $image->media;
            $error = match (true) {
                $media === null => t('carousel.error.media_required', domain: 'carousel'),
                $media->type !== MediaType::IMG->getSlug() => t('carousel.error.media_type', domain: 'carousel'),
                isset($seen[$media->id]) => t('carousel.error.media_duplicate', domain: 'carousel'),
                $media->trashed && !in_array($media->id, $kept, true) => t(
                    'carousel.error.media_trashed',
                    domain: 'carousel',
                ),
                default => null,
            };
            if ($error !== null) {
                $this->addViolation($error, $path . '.media');
            }
            if ($media !== null) {
                $seen[$media->id] = true;
            }

            $captions = array_values($image->translations);
            $this->validateLocales($captions, $path . '.translations');
            foreach ($captions as $j => $caption) {
                if (mb_strlen(trim((string) $caption->caption)) > self::TEXT_MAX_LENGTH) {
                    $this->addViolation(
                        t('carousel.error.caption_length', domain: 'carousel'),
                        $path . '.translations[' . $j . '].caption',
                    );
                }
            }
        }
    }

    /**
     * Langues du site, chacune une seule fois
     * @param TitleTranslationInput[]|CarouselCaptionInput[] $translations
     * @param string $path
     * @return string[] langues valides reçues
     */
    private function validateLocales(array $translations, string $path): array
    {
        $locales = $this->carouselService->getLocales();
        $seen = [];
        foreach ($translations as $i => $translation) {
            $locale = $translation->locale;
            $error = match (true) {
                !in_array($locale, $locales, true) => t('carousel.error.locale', ['{locale}' => $locale], 'carousel'),
                in_array($locale, $seen, true) => t(
                    'carousel.error.locale_duplicate',
                    ['{locale}' => $locale],
                    'carousel',
                ),
                default => null,
            };
            if ($error !== null) {
                $this->addViolation($error, $path . '[' . $i . '].locale');
                continue;
            }
            $seen[] = $locale;
        }
        return $seen;
    }

    /**
     * Médias du carrousel avant sa modification, acceptés même à la corbeille
     * @return int[]
     */
    private function getPreviousMediaIds(): array
    {
        $previous = $this->requestStack->getCurrentRequest()?->attributes->get('previous_data');
        return $previous instanceof AdminCarousel
            ? array_map(fn(AdminCarouselImage $image) => $image->media->id, $previous->images)
            : [];
    }
}
