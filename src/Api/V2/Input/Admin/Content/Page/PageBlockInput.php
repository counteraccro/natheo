<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Bloc d'une page en écriture
 */

namespace App\Api\V2\Input\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Enum\Admin\Content\Page\PageContentType;

final class PageBlockInput
{
    /**
     * Bloc existant de la page à modifier, null pour un nouveau bloc
     */
    public ?int $id = null;

    /**
     * Emplacement dans la mise en page, de 1 à son nombre d'emplacements
     */
    #[ApiProperty(required: true)]
    public int $slot = 0;

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageContentType::class],
        ),
    ]
    public string $type = '';

    #[ApiProperty(required: true)]
    public ?PageBlockContentInput $content = null;
}
