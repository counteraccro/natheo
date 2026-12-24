<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Vidéo reconnue à son adresse dans un texte Markdown
 */

namespace App\Dto\Markdown;

use App\Enum\Global\Markdown\VideoProvider;

final readonly class VideoSource
{
    /**
     * @param VideoProvider $provider origine de la vidéo
     * @param string|null $id identifiant chez l'hébergeur, null pour un fichier
     * @param string $url adresse écrite dans le texte
     */
    public function __construct(public VideoProvider $provider, public ?string $id, public string $url) {}
}
