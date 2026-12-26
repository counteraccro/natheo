<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Bloc league/commonmark d'une référence à un carrousel
 */

namespace App\Service\Global\Markdown\Carousel;

use League\CommonMark\Node\Block\AbstractBlock;

final class CarouselBlock extends AbstractBlock
{
    /**
     * @param int $carouselId
     */
    public function __construct(public readonly int $carouselId)
    {
        parent::__construct();
    }
}
