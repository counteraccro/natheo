<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Début d'une référence à un carrousel ; dans la suite d'un paragraphe ou en retrait de code, elle reste du texte
 */

namespace App\Service\Global\Markdown\Carousel;

use League\CommonMark\Parser\Block\BlockStart;
use League\CommonMark\Parser\Block\BlockStartParserInterface;
use League\CommonMark\Parser\Cursor;
use League\CommonMark\Parser\MarkdownParserStateInterface;

final class CarouselBlockStartParser implements BlockStartParserInterface
{
    /**
     * @param Cursor $cursor
     * @param MarkdownParserStateInterface $parserState
     * @return BlockStart|null
     */
    public function tryStart(Cursor $cursor, MarkdownParserStateInterface $parserState): ?BlockStart
    {
        if ($cursor->isIndented() || $parserState->getParagraphContent() !== null) {
            return BlockStart::none();
        }
        $cursor->advanceToNextNonSpaceOrTab();
        $id = CarouselReference::parseLine($cursor->getRemainder());
        if ($id === null) {
            return BlockStart::none();
        }
        $cursor->advanceToEnd();
        return BlockStart::of(new CarouselBlockParser($id))->at($cursor);
    }
}
