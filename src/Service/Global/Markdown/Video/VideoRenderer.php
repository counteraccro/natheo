<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rendu des images dont l'adresse est une vidéo : lecteur pour un fichier, figure chargée au clic pour un hébergeur
 */

namespace App\Service\Global\Markdown\Video;

use App\Dto\Markdown\VideoSource;
use App\Enum\Global\Markdown\VideoProvider;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\NodeIterator;
use League\CommonMark\Node\StringContainerInterface;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;
use League\CommonMark\Util\Xml;

final readonly class VideoRenderer implements NodeRendererInterface
{
    /**
     * @param VideoSourceParser $parser
     * @param VideoPosterResolver|null $posterResolver
     * @param bool $asLink vidéo rendue en simple lien vers son adresse, dans son paragraphe
     */
    public function __construct(
        private VideoSourceParser $parser,
        private ?VideoPosterResolver $posterResolver,
        private bool $asLink = false,
    ) {}

    /**
     * Vidéo rendue, ou null pour laisser le rendu par défaut (image, paragraphe sans vidéo seule)
     * @param Node $node
     * @param ChildNodeRendererInterface $childRenderer
     * @return \Stringable|string|null
     */
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): \Stringable|string|null
    {
        if ($node instanceof Paragraph && !$this->asLink) {
            // Une vidéo seule sort du paragraphe : une figure n'a pas sa place dans un <p>
            return $this->aloneVideo($node) !== null ? $childRenderer->renderNodes($node->children()) : null;
        }
        if (!($node instanceof Image)) {
            return null;
        }

        $source = $this->parser->parse($node->getUrl());
        if ($source === null) {
            return null;
        }
        $title = $this->title($node);

        if ($this->asLink) {
            return new HtmlElement('a', ['href' => $source->url], Xml::escape($title));
        }
        if ($source->provider === VideoProvider::FILE) {
            return $this->fileVideo($source, $title);
        }
        $parent = $node->parent();
        return $this->embed($source, $title, $parent instanceof Paragraph && $this->aloneVideo($parent) === $node);
    }

    /**
     * Lecteur d'une vidéo de la médiathèque, sans lecture automatique
     * @param VideoSource $source
     * @param string $title
     * @return HtmlElement
     */
    private function fileVideo(VideoSource $source, string $title): HtmlElement
    {
        $attributes = ['class' => 'natheo-video', 'controls' => true, 'preload' => 'metadata'];
        $poster = $this->posterResolver?->posterUrl($source->url);
        if ($poster !== null) {
            $attributes['poster'] = $poster;
        }
        $attributes['src'] = $source->url;
        $attributes['aria-label'] = $title;

        return new HtmlElement(
            'video',
            $attributes,
            new HtmlElement('a', ['href' => $source->url], Xml::escape($title)),
        );
    }

    /**
     * Figure d'une vidéo YouTube ou Dailymotion : un lien chez l'hébergeur, rien n'est chargé chez lui
     * @param VideoSource $source
     * @param string $title
     * @param bool $block figure seule dans son bloc, sinon élément en ligne
     * @return HtmlElement
     */
    private function embed(VideoSource $source, string $title, bool $block): HtmlElement
    {
        return new HtmlElement(
            $block ? 'figure' : 'span',
            [
                'class' => 'natheo-video natheo-video-embed',
                'data-video-provider' => $source->provider->getSlug(),
                'data-video-id' => (string) $source->id,
            ],
            new HtmlElement(
                'a',
                ['class' => 'natheo-video-link', 'href' => $source->url, 'target' => '_blank', 'rel' => 'noopener'],
                [
                    new HtmlElement('span', ['class' => 'natheo-video-play', 'aria-hidden' => 'true'], ''),
                    new HtmlElement('span', ['class' => 'natheo-video-title'], Xml::escape($title)),
                    new HtmlElement('span', ['class' => 'natheo-video-provider'], (string) $source->provider->label()),
                ],
            ),
        );
    }

    /**
     * Image vidéo seule enfant du paragraphe, null sinon
     * @param Paragraph $paragraph
     * @return Image|null
     */
    private function aloneVideo(Paragraph $paragraph): ?Image
    {
        $child = $paragraph->firstChild();
        if (!($child instanceof Image) || $child->next() !== null) {
            return null;
        }
        return $this->parser->parse($child->getUrl()) !== null ? $child : null;
    }

    /**
     * Texte entre crochets, titre de la vidéo
     * @param Image $node
     * @return string
     */
    private function title(Image $node): string
    {
        $title = '';
        foreach (new NodeIterator($node) as $child) {
            if ($child instanceof StringContainerInterface) {
                $title .= $child->getLiteral();
            } elseif ($child instanceof Newline) {
                $title .= ' ';
            }
        }
        return trim($title);
    }
}
