<?php
/**
 * Type de PageContent
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Enum\Admin\Content\Page;

use App\Enum\Trait\EnumSlugTrait;

enum PageContentType: int
{
    use EnumSlugTrait;

    /**
     * Type texte pour les pages contents
     */
    case TEXT = 1;

    /**
     * Type FAQ pour les pages contents
     */
    case FAQ = 2;

    /**
     * Type listing pour les pages contents
     */
    case LISTING = 3;

    /**
     * Type carrousel pour les pages contents
     */
    case CAROUSEL = 4;
}
