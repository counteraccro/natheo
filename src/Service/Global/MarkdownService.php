<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.3
 * Conversion du Markdown en HTML
 */

namespace App\Service\Global;

use App\Service\Global\Markdown\Carousel\CarouselExtension;
use App\Service\Global\Markdown\Video\VideoExtension;
use App\Service\Global\Markdown\Video\VideoPosterResolver;
use App\Service\Global\Markdown\ContentHtmlSanitizer;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Exception\CommonMarkException;
use League\CommonMark\Extension\Attributes\AttributesExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Strikethrough\StrikethroughExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;

class MarkdownService
{
    private readonly ContentHtmlSanitizer $sanitizer;

    /**
     * @param VideoPosterResolver|null $videoPosterResolver couverture des vidéos de la médiathèque, absente sans lui
     */
    public function __construct(private readonly ?VideoPosterResolver $videoPosterResolver = null)
    {
        $this->sanitizer = new ContentHtmlSanitizer();
    }

    /**
     * Permet de convertir du Markdown en HTML, sans script ni formulaire
     * Le mode strict est à utiliser pour les contenus saisis par les visiteurs (commentaires) :
     * HTML échappé, liens dangereux (javascript:, data:...) supprimés, attributs personnalisés et vidéos interdits
     * @param string $text
     * @param bool $strict
     * @param int[]|null $carouselIds carrousels affichés sur le site, dont les références deviennent des repères et les
     *   autres disparaissent ; null laisse les références en texte, comme le mode strict
     * @return string
     * @throws CommonMarkException
     */
    public function convertMarkdownToHtml(string $text, bool $strict = false, ?array $carouselIds = null): string
    {
        $html = $this->convert($text, $strict, false, $carouselIds);
        return $strict ? $html : $this->sanitizer->sanitize($html);
    }

    /**
     * Convertit le Markdown d'un email en HTML : une vidéo, que les messageries ne lisent pas, devient un lien,
     * et un lien seul dans son paragraphe devient un bouton d'action
     * @param string $text
     * @return string
     * @throws CommonMarkException
     */
    public function convertMarkdownToMailHtml(string $text): string
    {
        return preg_replace(
            '#<p>\s*<a href="([^"]*)"[^>]*>((?:(?!</a>).)*)</a>\s*</p>#s',
            '<table role="presentation" class="email-action" cellpadding="0" cellspacing="0" border="0"><tr>' .
                '<td class="email-action-cell"><a class="email-action-link" href="$1">$2</a></td></tr></table>',
            $this->convert($text, false, true),
        );
    }

    /**
     * Convertit du Markdown en texte brut (sans balise), en mode strict
     * @param string $text
     * @return string
     * @throws CommonMarkException
     */
    public function convertMarkdownToText(string $text): string
    {
        $html = $this->convertMarkdownToHtml($text, true);
        $plain = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $plain));
    }

    /**
     * Partie texte d'un email tirée de son HTML : paragraphes séparés par une ligne vide, adresse des liens
     * gardée entre parenthèses
     * @param string $html
     * @return string
     */
    public function convertMailHtmlToText(string $html): string
    {
        $html = preg_replace_callback(
            '#<a\s[^>]*href="([^"]*)"[^>]*>(.*?)</a>#is',
            function (array $match): string {
                $url = html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $label = trim(html_entity_decode(strip_tags($match[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                return htmlspecialchars($label === '' || $label === $url ? $url : $label . ' (' . $url . ')');
            },
            $html,
        );
        $html = preg_replace('#<br\s*/?>\s*#i', "\n", $html);
        $html = preg_replace('#</(p|h[1-6]|li|blockquote|pre|tr|table|ul|ol|div)>|<hr\s*/?>#i', "$0\n\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $lines = array_map(fn(string $line) => trim(preg_replace('/[ \t]+/u', ' ', $line)), explode("\n", $text));
        return trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines)));
    }

    /**
     * Conversion commune, extensions choisies selon le mode
     * @param string $text
     * @param bool $strict
     * @param bool $videoAsLink vidéo rendue en simple lien
     * @param int[]|null $carouselIds carrousels affichés, null pour laisser les références en texte
     * @return string
     * @throws CommonMarkException
     */
    private function convert(string $text, bool $strict, bool $videoAsLink, ?array $carouselIds = null): string
    {
        $config = $strict ? ['html_input' => 'escape', 'allow_unsafe_links' => false] : [];

        $environment = new Environment($config);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new TableExtension());
        $environment->addExtension(new StrikethroughExtension());
        if (!$strict) {
            $environment->addExtension(new AttributesExtension());
            $environment->addExtension(new VideoExtension($this->videoPosterResolver, $videoAsLink));
            if ($carouselIds !== null) {
                $environment->addExtension(new CarouselExtension($carouselIds));
            }
        }
        $converter = new MarkdownConverter($environment);
        return $converter->convert($text)->getContent();
    }
}
