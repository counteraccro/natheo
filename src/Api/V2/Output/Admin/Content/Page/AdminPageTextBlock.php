<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Contenu d'un bloc texte : Markdown de chaque langue, pour l'API d'administration
 */

namespace App\Api\V2\Output\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminPageTextBlock
{
    /**
     * @param AdminPageBlockText[] $translations dans l'ordre des langues du site
     */
    public function __construct(
        #[Groups([AdminPageBlock::GROUP])] #[ApiProperty(required: true, genId: false)] public array $translations,
    ) {}
}
