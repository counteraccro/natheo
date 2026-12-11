<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Commentaires d'une page, en écriture
 */

namespace App\Api\V2\Input\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Enum\Admin\Comment\CommentStatus;
use Symfony\Component\Validator\Constraints as Assert;

final class PageCommentsInput
{
    #[ApiProperty(required: true)]
    public bool $open = true;

    /**
     * Statut donné aux nouveaux commentaires
     */
    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => CommentStatus::class],
        ),
    ]
    #[Assert\Choice(callback: [CommentStatus::class, 'getSlugs'])]
    public string $rule = '';
}
