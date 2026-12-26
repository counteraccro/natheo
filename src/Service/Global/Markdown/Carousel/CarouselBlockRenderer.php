<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Repère HTML d'un carrousel, rien pour un carrousel absent du site
 */

namespace App\Service\Global\Markdown\Carousel;

use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;

final readonly class CarouselBlockRenderer implements NodeRendererInterface
{
    /**
     * @param int[] $visibleIds
     */
    public function __construct(private array $visibleIds) {}

    /**
     * @param Node $node
     * @param ChildNodeRendererInterface $childRenderer
     * @return string
     */
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): string
    {
        return $node instanceof CarouselBlock && in_array($node->carouselId, $this->visibleIds, true)
            ? self::marker($node->carouselId)
            : '';
    }

    /**
     * Repère d'un carrousel dans le HTML d'un texte
     * @param int $id
     * @return string
     */
    public static function marker(int $id): string
    {
        return '<div class="natheo-carousel" data-carousel-id="' . $id . '"></div>';
    }
}
