<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Contenu d'un bloc texte dans l'API v2, rendu en HTML
 */

namespace App\Api\V2\Output\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class TextContent
{
    /**
     * @param string $html un élément `data-carousel-id` y marque la place de chaque carrousel
     * @param CarouselContent[] $carousels carrousels cités par le texte
     */
    public function __construct(
        #[Groups(['page_content:read'])] #[ApiProperty(required: true)] public string $html,
        #[Groups(['page_content:read'])] #[ApiProperty(genId: false, required: true)] public array $carousels = [],
    ) {}
}
