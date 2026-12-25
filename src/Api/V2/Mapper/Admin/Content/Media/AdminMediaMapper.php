<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Conversion d'un média en ressource AdminMedia
 */

namespace App\Api\V2\Mapper\Admin\Content\Media;

use App\Api\V2\Mapper\Admin\AdminTranslationMapper;
use App\Api\V2\Output\Admin\Content\Media\AdminMediaFolderPathItem;
use App\Api\V2\Output\Admin\Content\Media\AdminMediaTranslation;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\Content\Media\AdminMedia;
use App\Entity\Admin\Content\Media\Media;
use App\Entity\Admin\Content\Media\MediaTranslation;

final readonly class AdminMediaMapper
{
    /**
     * @param string[] $locales langues du site
     * @param string $locale langue de contenu
     * @param string $defaultLocale langue par défaut du site
     */
    public function __construct(private array $locales, private string $locale, private string $defaultLocale) {}

    /**
     * Ressource complète, avec le titre et le texte alternatif de chaque langue
     * @param Media $media
     * @param AdminMediaFolderPathItem[] $folderPath
     * @param string|null $url
     * @param string|null $thumbnailUrl
     * @param string|null $mediumUrl
     * @param int $usageCount
     * @param Permissions $permissions
     * @return AdminMedia
     */
    public function map(
        Media $media,
        array $folderPath,
        ?string $url,
        ?string $thumbnailUrl,
        ?string $mediumUrl,
        int $usageCount,
        Permissions $permissions,
    ): AdminMedia {
        $translation = $this->findTranslation($media, $this->locale);
        $default = $this->findTranslation($media, $this->defaultLocale);
        $user = $media->getUser();

        $resource = $this->mapSummary(
            $media,
            $translation?->getTitle() ?? $default?->getTitle(),
            $translation?->getAlt() ?? $default?->getAlt(),
            $folderPath,
            $url,
            $thumbnailUrl,
            $mediumUrl,
            $usageCount,
            $user === null ? null : new AdminAuthor((int) $user->getId(), (string) $user->getLogin()),
            $permissions,
        );
        $resource->translations = AdminTranslationMapper::inSiteOrder(
            $this->locales,
            $media->getMediaTranslations(),
            fn($translation, string $locale) => new AdminMediaTranslation(
                $locale,
                $translation->getTitle(),
                $translation->getAlt(),
            ),
        );
        return $resource;
    }

    /**
     * Ressource d'une collection, titre, texte alternatif, auteur et usages lus par la requête
     * @param Media $media
     * @param string|null $title
     * @param string|null $alt
     * @param AdminMediaFolderPathItem[] $folderPath
     * @param string|null $url
     * @param string|null $thumbnailUrl
     * @param string|null $mediumUrl
     * @param int $usageCount
     * @param AdminAuthor|null $author
     * @param Permissions $permissions
     * @return AdminMedia
     */
    public function mapSummary(
        Media $media,
        ?string $title,
        ?string $alt,
        array $folderPath,
        ?string $url,
        ?string $thumbnailUrl,
        ?string $mediumUrl,
        int $usageCount,
        ?AdminAuthor $author,
        Permissions $permissions,
    ): AdminMedia {
        $resource = new AdminMedia();
        $resource->id = (int) $media->getId();
        $resource->name = (string) $media->getName();
        $resource->title = $title ?? (string) $media->getName();
        $resource->alt = $alt;
        $resource->type = (string) $media->getType()?->getSlug();
        $resource->mimeType = (string) $media->getMimeType();
        $resource->extension = (string) $media->getExtension();
        $resource->size = (int) $media->getSize();
        $resource->width = $media->getWidth();
        $resource->height = $media->getHeight();
        $resource->duration = $media->getDuration();
        $resource->url = $url;
        $resource->thumbnailUrl = $thumbnailUrl;
        $resource->mediumUrl = $mediumUrl;
        $resource->folderPath = $folderPath;
        $resource->trashed = $media->isTrashed();
        $resource->trashedAt = $media->getTrashedAt()?->format(\DateTimeInterface::ATOM);
        $resource->usageCount = $usageCount;
        $resource->author = $author;
        $resource->createdAt = $media->getCreatedAt()?->format(\DateTimeInterface::ATOM);
        $resource->updatedAt = $media->getUpdateAt()?->format(\DateTimeInterface::ATOM);
        $resource->permissions = $permissions;
        return $resource;
    }

    /**
     * Média affiché dans une autre ressource (groupe AdminMedia::EMBED_GROUP)
     * @param Media $media
     * @param string|null $url
     * @param string|null $thumbnailUrl
     * @param string|null $mediumUrl
     * @return AdminMedia
     */
    public function mapEmbedded(Media $media, ?string $url, ?string $thumbnailUrl, ?string $mediumUrl): AdminMedia
    {
        $translation = $this->findTranslation($media, $this->locale);
        $default = $this->findTranslation($media, $this->defaultLocale);

        $resource = new AdminMedia();
        $resource->id = (int) $media->getId();
        $resource->title = $translation?->getTitle() ?? ($default?->getTitle() ?? (string) $media->getName());
        $resource->alt = $translation?->getAlt() ?? $default?->getAlt();
        $resource->width = $media->getWidth();
        $resource->height = $media->getHeight();
        $resource->url = $url;
        $resource->thumbnailUrl = $thumbnailUrl;
        $resource->mediumUrl = $mediumUrl;
        $resource->trashed = $media->isTrashed();
        return $resource;
    }

    /**
     * Traduction d'une langue, sans repli sur une autre
     * @param Media $media
     * @param string $locale
     * @return MediaTranslation|null
     */
    private function findTranslation(Media $media, string $locale): ?MediaTranslation
    {
        return $media
            ->getMediaTranslations()
            ->findFirst(fn(int|string $key, MediaTranslation $translation) => $translation->getLocale() === $locale);
    }
}
