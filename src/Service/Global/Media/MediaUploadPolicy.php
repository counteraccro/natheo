<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fichiers acceptés par la médiathèque : extensions, types MIME réels et tailles maximales
 */

namespace App\Service\Global\Media;

use App\Enum\Admin\System\Options\OptionSystem;
use App\Service\Admin\System\OptionSystemService;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class MediaUploadPolicy
{
    /**
     * Types MIME réels acceptés pour chaque extension, le couple étant toujours vérifié ensemble.
     * application/zip n'est toléré que pour les formats OOXML, qui sont des archives
     * @var array<string, string[]>
     */
    public const array MIME_TYPES_BY_EXTENSION = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xls' => ['application/vnd.ms-excel'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'ppt' => ['application/vnd.ms-powerpoint'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
        'mp4' => ['video/mp4'],
        'webm' => ['video/webm'],
    ];

    /**
     * Taille maximale d'un fichier autre qu'une vidéo, en octets
     * @var int
     */
    public const int FILE_MAX_SIZE = 20 * 1024 * 1024;

    /**
     * Nombre maximal de pixels d'une image, décodée en entier par GD
     * @var int
     */
    public const int IMAGE_MAX_PIXELS = 40_000_000;

    /**
     * Largeur ou hauteur maximale déclarée pour une vidéo
     * @var int
     */
    public const int VIDEO_MAX_DIMENSION = 8192;

    /**
     * Durée maximale déclarée pour une vidéo, en secondes
     * @var int
     */
    public const int VIDEO_MAX_DURATION = 86400;

    public function __construct(private readonly OptionSystemService $optionSystemService) {}

    /**
     * Extension acceptée et cohérente avec le type MIME réel du fichier
     * @param string $extension
     * @param string $mimeType
     * @return bool
     */
    public function accepts(string $extension, string $mimeType): bool
    {
        return in_array($mimeType, self::MIME_TYPES_BY_EXTENSION[strtolower($extension)] ?? [], true);
    }

    /**
     * Extension d'une vidéo
     * @param string $extension
     * @return bool
     */
    public function isVideo(string $extension): bool
    {
        return str_starts_with(self::MIME_TYPES_BY_EXTENSION[strtolower($extension)][0] ?? '', 'video/');
    }

    /**
     * Taille maximale acceptée pour un fichier, bornée par la configuration de PHP
     * @param bool $video
     * @return int octets
     */
    public function maxSize(bool $video): int
    {
        $max = $video
            ? (int) $this->optionSystemService->getValueByKey(OptionSystem::OS_MEDIA_VIDEO_MAX_SIZE->value) *
                1024 *
                1024
            : self::FILE_MAX_SIZE;
        $limit = UploadedFile::getMaxFilesize();
        return $limit > 0 ? (int) min($max, $limit) : $max;
    }
}
