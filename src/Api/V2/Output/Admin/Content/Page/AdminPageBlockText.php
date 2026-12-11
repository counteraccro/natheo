<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Texte d'un bloc dans une langue, en Markdown, pour l'API d'administration
 */

namespace App\Api\V2\Output\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminPageBlockText
{
    public function __construct(
        #[Groups([AdminPageBlock::GROUP])] #[ApiProperty(required: true)] public string $locale,
        #[Groups([AdminPageBlock::GROUP])] #[ApiProperty(required: true)] public string $text,
    ) {}
}
