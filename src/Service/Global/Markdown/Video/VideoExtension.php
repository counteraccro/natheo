<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Extension league/commonmark des vidéos écrites comme des images, jamais ajoutée en mode strict
 */

namespace App\Service\Global\Markdown\Video;

use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Node\Block\Paragraph;

final readonly class VideoExtension implements ExtensionInterface
{
    /**
     * @param VideoPosterResolver|null $posterResolver
     * @param bool $asLink vidéo rendue en simple lien vers son adresse (emails)
     */
    public function __construct(private ?VideoPosterResolver $posterResolver = null, private bool $asLink = false) {}

    /**
     * Rendu prioritaire sur celui des images et des paragraphes, qui reprennent la main hors vidéo
     * @param EnvironmentBuilderInterface $environment
     * @return void
     */
    public function register(EnvironmentBuilderInterface $environment): void
    {
        $renderer = new VideoRenderer(new VideoSourceParser(), $this->posterResolver, $this->asLink);
        $environment->addRenderer(Image::class, $renderer, 10);
        $environment->addRenderer(Paragraph::class, $renderer, 10);
    }
}
