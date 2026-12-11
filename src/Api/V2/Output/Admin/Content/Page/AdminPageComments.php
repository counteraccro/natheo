<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Commentaires d'une page : ouverture et règle de modération, pour l'API d'administration
 */

namespace App\Api\V2\Output\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Enum\Admin\Comment\CommentStatus;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminPageComments
{
    /**
     * @param bool $open
     * @param string $rule slug de CommentStatus donné aux nouveaux commentaires
     */
    public function __construct(
        #[Groups([AdminPageBlock::GROUP])] #[ApiProperty(required: true)] public bool $open,
        #[
            Groups([AdminPageBlock::GROUP]),
            ApiProperty(
                required: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => CommentStatus::class],
            ),
        ]
        public string $rule,
    ) {}
}
