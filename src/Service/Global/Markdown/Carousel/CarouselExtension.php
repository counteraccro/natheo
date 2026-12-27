<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Extension league/commonmark des carrousels cités dans les textes du site
 */

namespace App\Service\Global\Markdown\Carousel;

use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Extension\ExtensionInterface;

final readonly class CarouselExtension implements ExtensionInterface
{
    /**
     * @param int[] $visibleIds carrousels affichés sur le site
     */
    public function __construct(private array $visibleIds) {}

    /**
     * @param EnvironmentBuilderInterface $environment
     * @return void
     */
    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment->addBlockStartParser(new CarouselBlockStartParser(), 80);
        $environment->addRenderer(CarouselBlock::class, new CarouselBlockRenderer($this->visibleIds));
    }
}
