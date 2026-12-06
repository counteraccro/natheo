<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Contenu d'un bloc FAQ, pour l'API d'administration
 */

namespace App\Api\V2\Output\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminPageFaqBlock
{
    /**
     * @param AdminPageFaq|null $faq null quand la FAQ a été supprimée
     */
    public function __construct(
        #[Groups([AdminPageBlock::GROUP])] #[ApiProperty(required: true, genId: false)] public ?AdminPageFaq $faq,
    ) {}
}
