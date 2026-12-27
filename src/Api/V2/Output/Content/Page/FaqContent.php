<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Contenu d'un bloc FAQ dans l'API v2
 */

namespace App\Api\V2\Output\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class FaqContent
{
    /**
     * @param string $title
     * @param FaqContentCategory[] $categories
     * @param CarouselContent[] $carousels carrousels cités par les réponses
     */
    public function __construct(
        #[Groups(['page_content:read'])] #[ApiProperty(required: true)] public string $title,
        #[Groups(['page_content:read'])] #[ApiProperty(genId: false, required: true)] public array $categories,
        #[Groups(['page_content:read'])] #[ApiProperty(genId: false, required: true)] public array $carousels = [],
    ) {}
}
