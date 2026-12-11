<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Couverture d'une vidéo de la médiathèque citée dans un texte, retrouvée sans requête en base
 */

namespace App\Service\Global\Markdown\Video;

use App\Service\Global\Media\MediaStorage;
use App\Service\Global\Media\MediaUrlBuilder;
use League\Flysystem\FilesystemException;

class VideoPosterResolver
{
    public function __construct(
        private readonly MediaUrlBuilder $mediaUrlBuilder,
        private readonly MediaStorage $mediaStorage,
    ) {}

    /**
     * URL de la couverture, null pour une vidéo hors du stockage ou sans couverture
     * @param string $url adresse de la vidéo écrite dans le texte
     * @return string|null
     */
    public function posterUrl(string $url): ?string
    {
        $key = $this->mediaUrlBuilder->keyFromUrl($url);
        if ($key === null) {
            return null;
        }

        try {
            return $this->mediaStorage->hasThumbnail($key) ? $this->mediaUrlBuilder->thumbnailUrl($key) : null;
        } catch (FilesystemException) {
            return null;
        }
    }
}
