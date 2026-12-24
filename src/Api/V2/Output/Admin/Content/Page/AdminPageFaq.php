<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * FAQ affichée par un bloc, titre dans la langue de contenu, pour l'API d'administration
 */

namespace App\Api\V2\Output\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminPageFaq
{
    public function __construct(
        #[Groups([AdminPageBlock::GROUP])] #[ApiProperty(required: true)] public int $id,
        #[Groups([AdminPageBlock::GROUP])] #[ApiProperty(required: true)] public string $title,
        #[Groups([AdminPageBlock::GROUP])] #[ApiProperty(required: true)] public bool $disabled,
    ) {}
}
