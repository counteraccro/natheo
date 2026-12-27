<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtre du HTML des textes du site : mise en forme, images et vidéos gardées, scripts et formulaires retirés
 */

namespace App\Service\Global\Markdown;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final class ContentHtmlSanitizer
{
    /**
     * Éléments retirés avec leur contenu. Un autre élément inconnu perd sa balise et garde son texte
     * @var string[]
     */
    private const array DROPPED_ELEMENTS = [
        'applet',
        'base',
        'embed',
        'form',
        'frame',
        'frameset',
        'iframe',
        'input',
        'link',
        'math',
        'meta',
        'noscript',
        'object',
        'portal',
        'script',
        'select',
        'style',
        'svg',
        'template',
        'textarea',
        'title',
    ];

    /**
     * Attributs gardés en plus de ceux que Symfony juge sûrs, avec les éléments qui les acceptent
     * @var array<string, string|string[]>
     */
    private const array EXTRA_ATTRIBUTES = [
        'class' => '*',
        'style' => '*',
        'hidden' => '*',
        'aria-describedby' => '*',
        'aria-expanded' => '*',
        'aria-hidden' => '*',
        'aria-label' => '*',
        'aria-labelledby' => '*',
        'data-carousel-id' => ['div'],
        'data-video-id' => '*',
        'data-video-provider' => '*',
        'download' => ['a'],
        'name' => ['a'],
        'value' => ['li', 'progress'],
    ];

    private ?HtmlSanitizer $sanitizer = null;

    /**
     * @param string $html
     * @return string
     */
    public function sanitize(string $html): string
    {
        $this->sanitizer ??= new HtmlSanitizer($this->buildConfig());
        return $this->sanitizer->sanitize($html);
    }

    /**
     * @return HtmlSanitizerConfig
     */
    private function buildConfig(): HtmlSanitizerConfig
    {
        $config = (new HtmlSanitizerConfig())
            ->defaultAction(HtmlSanitizerAction::Block)
            ->allowSafeElements()
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel', 'sms'])
            ->allowMediaSchemes(['http', 'https', 'data'])
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->withAttributeSanitizer(new StyleAttributeSanitizer())
            ->withMaxInputLength(-1);
        foreach (self::EXTRA_ATTRIBUTES as $attribute => $elements) {
            $config = $config->allowAttribute($attribute, $elements);
        }
        foreach (self::DROPPED_ELEMENTS as $element) {
            $config = $config->dropElement($element);
        }
        return $config;
    }
}
