<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture d'une référence à un carrousel, un bloc d'une seule ligne
 */

namespace App\Service\Global\Markdown\Carousel;

use League\CommonMark\Parser\Block\AbstractBlockContinueParser;
use League\CommonMark\Parser\Block\BlockContinue;
use League\CommonMark\Parser\Block\BlockContinueParserInterface;
use League\CommonMark\Parser\Cursor;

final class CarouselBlockParser extends AbstractBlockContinueParser
{
    private readonly CarouselBlock $block;

    /**
     * @param int $carouselId
     */
    public function __construct(int $carouselId)
    {
        $this->block = new CarouselBlock($carouselId);
    }

    /**
     * @return CarouselBlock
     */
    public function getBlock(): CarouselBlock
    {
        return $this->block;
    }

    /**
     * @param Cursor $cursor
     * @param BlockContinueParserInterface $activeBlockParser
     * @return BlockContinue|null
     */
    public function tryContinue(Cursor $cursor, BlockContinueParserInterface $activeBlockParser): ?BlockContinue
    {
        return BlockContinue::none();
    }
}
