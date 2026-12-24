<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Origine d'une vidéo citée dans un texte Markdown
 */

namespace App\Enum\Global\Markdown;

use App\Enum\Trait\EnumSlugTrait;

enum VideoProvider: string
{
    use EnumSlugTrait;

    case FILE = 'file';

    case YOUTUBE = 'youtube';

    case DAILYMOTION = 'dailymotion';

    /**
     * Nom de l'hébergeur affiché sur la figure, null pour un fichier
     * @return string|null
     */
    public function label(): ?string
    {
        return match ($this) {
            self::FILE => null,
            self::YOUTUBE => 'YouTube',
            self::DAILYMOTION => 'Dailymotion',
        };
    }
}
