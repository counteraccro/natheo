<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Image d'un bloc carrousel dans l'API v2
 */

namespace App\Api\V2\Output\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class CarouselContentImage
{
    /**
     * @param string $url fichier original
     * @param string|null $mediumUrl version de 1600 px de côté au plus, null si elle n'existe pas
     * @param string|null $thumbnailUrl version de 480 px de côté au plus, null si elle n'existe pas
     * @param int|null $width largeur de l'original, en pixels
     * @param int|null $height hauteur de l'original, en pixels
     * @param string $alt texte alternatif, à défaut celui de la langue par défaut du site, vide sans aucun des deux
     * @param string|null $caption légende dans la langue demandée
     */
    public function __construct(
        #[Groups(['page_content:read'])] #[ApiProperty(required: true)] public string $url,
        #[Groups(['page_content:read'])] #[ApiProperty(required: true)] public ?string $mediumUrl,
        #[Groups(['page_content:read'])] #[ApiProperty(required: true)] public ?string $thumbnailUrl,
        #[Groups(['page_content:read'])] #[ApiProperty(required: true)] public ?int $width,
        #[Groups(['page_content:read'])] #[ApiProperty(required: true)] public ?int $height,
        #[Groups(['page_content:read'])] #[ApiProperty(required: true)] public string $alt,
        #[Groups(['page_content:read'])] #[ApiProperty(required: true)] public ?string $caption,
    ) {}
}
