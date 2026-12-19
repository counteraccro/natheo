<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Valide ValidMediaInput, messages du domaine media rattachés au champ en erreur
 */

namespace App\Api\V2\Validator\Admin\Content\Media;

use App\Api\V2\Input\Admin\Content\Media\CreateMediaArchiveInput;
use App\Api\V2\Input\Admin\Content\Media\CreateMediaInput;
use App\Api\V2\Input\Admin\Content\Media\CreateMediaPosterInput;
use App\Api\V2\Input\Admin\Content\Media\MediaTranslationInput;
use App\Api\V2\Input\Admin\Content\Media\UpdateMediaInput;
use App\Api\V2\Resource\Admin\Content\Media\AdminMediaFolder;
use App\Api\V2\Validator\AbstractTranslatedInputValidator;
use App\Service\Global\Media\MediaImageProcessor;
use App\Service\Api\Admin\Content\Media\ApiAdminMediaService;
use App\Service\Global\Media\MediaUploadPolicy;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

use function Symfony\Component\Translation\t;

final class ValidMediaInputValidator extends AbstractTranslatedInputValidator
{
    /**
     * Longueur maximale d'un titre ou d'un texte alternatif
     * @var int
     */
    public const int TEXT_MAX_LENGTH = 255;

    public function __construct(
        private readonly MediaUploadPolicy $uploadPolicy,
        private readonly ApiAdminMediaService $mediaService,
    ) {}

    /**
     * @param mixed $value
     * @param Constraint $constraint
     * @return void
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!($constraint instanceof ValidMediaInput)) {
            throw new UnexpectedTypeException($constraint, ValidMediaInput::class);
        }
        if ($value instanceof CreateMediaArchiveInput) {
            if ($value->medias === [] && $value->folders === []) {
                $this->addViolation(t('media.error.archive_empty', domain: 'media'), 'medias');
            }
            return;
        }
        if ($value instanceof CreateMediaPosterInput) {
            $value->cover === null
                ? $this->addViolation(t('media.error.cover.invalid', domain: 'media'), 'cover')
                : $this->validateCover($value->cover);
            return;
        }
        if ($value instanceof UpdateMediaInput) {
            $this->validateFolder($value->getFolder());
            $this->validateTranslations($value->translations ?? []);
            return;
        }
        if (!($value instanceof CreateMediaInput)) {
            return;
        }

        $video = $this->validateFile($value->file);
        $this->validateFolder($value->folder);
        if ($value->title !== null && mb_strlen(trim($value->title)) > self::TEXT_MAX_LENGTH) {
            $this->addViolation(t('media.error.title_length', domain: 'media'), 'title');
        }
        if ($value->allowDuplicate !== null && !in_array($value->allowDuplicate, ['true', 'false'], true)) {
            $this->addViolation(t('media.error.allow_duplicate', domain: 'media'), 'allowDuplicate');
        }
        if ($video) {
            $this->validateVideo($value);
        } elseif ($value->cover !== null) {
            $this->addViolation(t('media.error.cover.not_video', domain: 'media'), 'cover');
        }
    }

    /**
     * Fichier présent, bien reçu, de type accepté et sous la taille maximale
     * @param UploadedFile|null $file
     * @return bool vrai pour une vidéo valide
     */
    private function validateFile(?UploadedFile $file): bool
    {
        if ($file === null) {
            $this->addViolation(t('media.error.file.required', domain: 'media'), 'file');
            return false;
        }
        if (!$file->isValid()) {
            $this->addViolation(t('media.error.file.upload', domain: 'media'), 'file');
            return false;
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (!$this->uploadPolicy->accepts($extension, (string) $file->getMimeType())) {
            $this->addViolation(
                t(
                    'media.error.file.type',
                    ['{extensions}' => implode(', ', array_keys(MediaUploadPolicy::MIME_TYPES_BY_EXTENSION))],
                    'media',
                ),
                'file',
            );
            return false;
        }

        $video = $this->uploadPolicy->isVideo($extension);
        $maxSize = $this->uploadPolicy->maxSize($video);
        if ($file->getSize() > $maxSize) {
            $this->addViolation(
                t('media.error.file.size', ['{size}' => (int) floor($maxSize / 1024 / 1024)], 'media'),
                'file',
            );
            return false;
        }
        if (!$video && $this->exceedsImagePixels($file)) {
            $this->addViolation(
                t('media.error.file.pixels', ['{max}' => MediaUploadPolicy::IMAGE_MAX_PIXELS / 1_000_000], 'media'),
                'file',
            );
        }
        return $video;
    }

    /**
     * Image dont le nombre de pixels dépasse ce que GD décode, lu dans l'en-tête sans décoder l'image
     * @param UploadedFile $file
     * @return bool
     */
    private function exceedsImagePixels(UploadedFile $file): bool
    {
        if (!in_array($file->getMimeType(), MediaImageProcessor::IMAGE_MIME_TYPES, true)) {
            return false;
        }
        $size = @getimagesize($file->getPathname());
        return $size !== false && $size[0] * $size[1] > MediaUploadPolicy::IMAGE_MAX_PIXELS;
    }

    /**
     * Langues du site sans doublon, titre obligatoire dans la langue par défaut, longueurs
     * @param MediaTranslationInput[] $translations
     * @return void
     */
    private function validateTranslations(array $translations): void
    {
        $locales = $this->mediaService->getLocales();
        $defaultLocale = $this->mediaService->getDefaultLocale();
        $seen = [];
        foreach (array_values($translations) as $i => $translation) {
            $path = 'translations[' . $i . ']';
            if (!in_array($translation->locale, $locales, true)) {
                $this->addViolation(
                    t('media.error.locale', ['{locale}' => $translation->locale], 'media'),
                    $path . '.locale',
                );
                continue;
            }
            if (isset($seen[$translation->locale])) {
                $this->addViolation(
                    t('media.error.locale_duplicate', ['{locale}' => $translation->locale], 'media'),
                    $path . '.locale',
                );
                continue;
            }
            $seen[$translation->locale] = true;

            if ($translation->locale === $defaultLocale && trim((string) $translation->title) === '') {
                $this->addViolation(t('media.error.title_required', domain: 'media'), $path . '.title');
            }
            if (mb_strlen(trim((string) $translation->title)) > self::TEXT_MAX_LENGTH) {
                $this->addViolation(t('media.error.title_length', domain: 'media'), $path . '.title');
            }
            if (mb_strlen(trim((string) $translation->alt)) > self::TEXT_MAX_LENGTH) {
                $this->addViolation(t('media.error.alt_length', domain: 'media'), $path . '.alt');
            }
        }
    }

    /**
     * Un média ne va pas dans un dossier à la corbeille
     * @param AdminMediaFolder|null $folder
     * @return void
     */
    private function validateFolder(?AdminMediaFolder $folder): void
    {
        if ($folder?->trashed === true) {
            $this->addViolation(t('media.error.folder_trashed', domain: 'media'), 'folder');
        }
    }

    /**
     * Dimensions, durée et couverture déclarées par le navigateur pour une vidéo
     * @param CreateMediaInput $value
     * @return void
     */
    private function validateVideo(CreateMediaInput $value): void
    {
        foreach (['width' => $value->width, 'height' => $value->height] as $field => $raw) {
            $dimension = CreateMediaInput::toInt($raw);
            if (
                $raw !== null &&
                ($dimension === null || $dimension < 1 || $dimension > MediaUploadPolicy::VIDEO_MAX_DIMENSION)
            ) {
                $this->addViolation(
                    t('media.error.video.dimension', ['{max}' => MediaUploadPolicy::VIDEO_MAX_DIMENSION], 'media'),
                    $field,
                );
            }
        }
        $duration = CreateMediaInput::toInt($value->duration);
        if ($value->duration !== null && ($duration === null || $duration > MediaUploadPolicy::VIDEO_MAX_DURATION)) {
            $this->addViolation(t('media.error.video.duration', domain: 'media'), 'duration');
        }

        if ($value->cover !== null) {
            $this->validateCover($value->cover);
        }
    }

    /**
     * Couverture bien reçue, image JPEG, PNG ou WebP lisible et sous la taille maximale
     * @param UploadedFile $cover
     * @return void
     */
    private function validateCover(UploadedFile $cover): void
    {
        $size = $cover->isValid() ? @getimagesize($cover->getPathname()) : false;
        if ($size === false || !in_array($cover->getMimeType(), MediaImageProcessor::COVER_MIME_TYPES, true)) {
            $this->addViolation(t('media.error.cover.invalid', domain: 'media'), 'cover');
            return;
        }
        if (max($size[0], $size[1]) > MediaImageProcessor::COVER_MAX_SOURCE_SIZE) {
            $this->addViolation(
                t('media.error.cover.too_large', ['{max}' => MediaImageProcessor::COVER_MAX_SOURCE_SIZE], 'media'),
                'cover',
            );
        }
    }
}
