<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Formats d'affichage d'un carrousel
 */

namespace App\Enum\Admin\Content\Carousel;

use App\Enum\Trait\EnumSlugTrait;

enum CarouselFormat: string
{
    use EnumSlugTrait;

    /**
     * Une image à la fois, sur toute la largeur
     */
    case FULL_WIDTH = 'full_width';

    /**
     * Une grande image et ses vignettes
     */
    case THUMBNAILS = 'thumbnails';

    /**
     * Plusieurs images visibles, à faire défiler
     */
    case MULTIPLE = 'multiple';
}
