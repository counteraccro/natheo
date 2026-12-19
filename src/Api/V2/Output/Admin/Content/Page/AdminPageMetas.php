<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Métas d'une page dans une langue, pour l'API d'administration
 */

namespace App\Api\V2\Output\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminPageMetas
{
    public function __construct(
        #[Groups([AdminPageTranslation::GROUP_METAS])] #[ApiProperty(required: true)] public string $description,
        #[Groups([AdminPageTranslation::GROUP_METAS])] #[ApiProperty(required: true)] public string $keywords,
        #[Groups([AdminPageTranslation::GROUP_METAS])] #[ApiProperty(required: true)] public string $author,
        #[Groups([AdminPageTranslation::GROUP_METAS])] #[ApiProperty(required: true)] public string $copyright,
    ) {}
}
