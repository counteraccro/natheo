<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rendu des vidéos par MarkdownService (VideoExtension)
 */

namespace App\Tests\Service\Global\Markdown\Video;

use App\Service\Global\Markdown\Video\VideoPosterResolver;
use App\Service\Global\MarkdownService;
use League\CommonMark\Exception\CommonMarkException;
use PHPUnit\Framework\TestCase;

class VideoExtensionTest extends TestCase
{
    private const string FILE = '/assets/natheotheque/2026/11/visite-abcd1234.mp4';

    /**
     * Vidéo de la médiathèque seule dans son paragraphe : lecteur sans <p>, sans couverture faute de résolveur
     * @return void
     * @throws CommonMarkException
     */
    public function testFileWithoutPoster(): void
    {
        $html = (new MarkdownService())->convertMarkdownToHtml('![Visite du back-office](' . self::FILE . ')');

        $this->assertSame(
            '<video class="natheo-video" controls preload="metadata" src="' .
                self::FILE .
                '" aria-label="Visite du back-office"><a href="' .
                self::FILE .
                '">Visite du back-office</a></video>',
            trim($html),
        );
    }

    /**
     * Couverture donnée par le résolveur ; une vidéo sans couverture n'a pas de poster
     * @return void
     * @throws CommonMarkException
     */
    public function testFileWithPoster(): void
    {
        $resolver = $this->createStub(VideoPosterResolver::class);
        $resolver
            ->method('posterUrl')
            ->willReturnCallback(fn(string $url) => $url === self::FILE ? '/thumbnails/visite.webp' : null);
        $markdown = new MarkdownService($resolver);

        $this->assertStringContainsString(
            'preload="metadata" poster="/thumbnails/visite.webp" src="' . self::FILE . '"',
            $markdown->convertMarkdownToHtml('![Visite](' . self::FILE . ')'),
        );
        $this->assertStringNotContainsString(
            'poster=',
            $markdown->convertMarkdownToHtml('![Externe](https://videos.example.org/a.webm)'),
        );
    }

    /**
     * YouTube seule : figure avec un lien chez l'hébergeur, aucune iframe ni ressource distante
     * @return void
     * @throws CommonMarkException
     */
    public function testEmbedAlone(): void
    {
        $url = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10';
        $html = trim((new MarkdownService())->convertMarkdownToHtml('![Présentation](' . $url . ')'));

        $this->assertSame(
            '<figure class="natheo-video natheo-video-embed" data-video-provider="youtube" data-video-id="dQw4w9WgXcQ">' .
                '<a class="natheo-video-link" href="https://www.youtube.com/watch?v&#61;dQw4w9WgXcQ&amp;t&#61;10" ' .
                'target="_blank" rel="noopener"><span class="natheo-video-play" aria-hidden="true"></span>' .
                '<span class="natheo-video-title">Présentation</span>' .
                '<span class="natheo-video-provider">YouTube</span></a></figure>',
            $html,
        );
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringNotContainsString('<img', $html);
    }

    /**
     * Dans une phrase, la vidéo reste dans le paragraphe, en élément en ligne
     * @return void
     * @throws CommonMarkException
     */
    public function testEmbedInSentence(): void
    {
        $html = (new MarkdownService())->convertMarkdownToHtml('Voir ![Démo](https://dai.ly/x8abcd1) ici.');

        $this->assertStringStartsWith(
            '<p>Voir <span class="natheo-video natheo-video-embed" data-video-provider="dailymotion" ' .
                'data-video-id="x8abcd1">',
            $html,
        );
        $this->assertStringContainsString(
            '<span class="natheo-video-provider">Dailymotion</span></a></span> ici.</p>',
            $html,
        );
    }

    /**
     * Le titre est échappé, dans l'attribut comme dans le texte
     * @return void
     * @throws CommonMarkException
     */
    public function testTitleEscaped(): void
    {
        $html = (new MarkdownService())->convertMarkdownToHtml(
            '![<b>x</b> & "y"](https://youtu.be/dQw4w9WgXcQ) ![a"b<](' . self::FILE . ')',
        );

        $this->assertStringContainsString(
            '<span class="natheo-video-title">&lt;b&gt;x&lt;/b&gt; &amp; &#34;y&#34;</span>',
            $html,
        );
        $this->assertStringContainsString('aria-label="a&#34;b&lt;"', $html);
        $this->assertStringNotContainsString('<b>', $html);
    }

    /**
     * Adresse non reconnue, autre hébergeur ou attributs d'image : rendu d'image inchangé
     * @return void
     * @throws CommonMarkException
     */
    public function testNotVideo(): void
    {
        $markdown = new MarkdownService();

        $this->assertSame(
            '<p><img src="https://vimeo.com/123" alt="Autre" /></p>',
            trim($markdown->convertMarkdownToHtml('![Autre](https://vimeo.com/123)')),
        );
        $this->assertSame(
            "<p>Texte</p>\n<p><img src=\"/a.png\" alt=\"Image\" /></p>",
            trim($markdown->convertMarkdownToHtml("Texte\n\n![Image](/a.png)")),
        );
    }

    /**
     * Mode strict (commentaires) : jamais de vidéo, l'adresse reste une image
     * @return void
     * @throws CommonMarkException
     */
    public function testStrict(): void
    {
        $markdown = new MarkdownService();

        $html = $markdown->convertMarkdownToHtml('![Vidéo](https://youtu.be/dQw4w9WgXcQ)', true);
        $this->assertSame('<p><img src="https://youtu.be/dQw4w9WgXcQ" alt="Vidéo" /></p>', trim($html));
        $html = $markdown->convertMarkdownToHtml('![Vidéo](' . self::FILE . ')', true);
        $this->assertStringNotContainsString('<video', $html);
    }

    /**
     * Vidéo suivie d'attributs d'image : attributs ignorés, vidéo rendue hors du paragraphe
     * @return void
     * @throws CommonMarkException
     */
    public function testWithAttributes(): void
    {
        $html = trim(
            (new MarkdownService())->convertMarkdownToHtml('![Visite](' . self::FILE . '){.image-medium .image-right}'),
        );

        $this->assertStringStartsWith('<video class="natheo-video"', $html);
        $this->assertStringNotContainsString('image-medium', $html);
    }

    /**
     * Ponctuation échappée par la fenêtre de l'éditeur : titre affiché tel qu'il a été saisi
     * @return void
     * @throws CommonMarkException
     */
    public function testTitleWithEscapedFormatting(): void
    {
        $html = (new MarkdownService())->convertMarkdownToHtml('![a \*b\* \_c\_ \`d\` \~e\~ R\&D](' . self::FILE . ')');

        $this->assertStringContainsString('aria-label="a *b* _c_ &#96;d&#96; ~e~ R&amp;D "', $html);
    }

    /**
     * Email : chaque vidéo devient un lien vers son adresse, un bouton quand elle est seule dans son paragraphe
     * @return void
     * @throws CommonMarkException
     */
    public function testMailRendersLink(): void
    {
        $html = (new MarkdownService())->convertMarkdownToMailHtml(
            '![Visite](' . self::FILE . ")\n\nVoir ![Démo <1>](https://youtu.be/dQw4w9WgXcQ) ici",
        );

        $this->assertSame(
            '<table role="presentation" class="email-action" cellpadding="0" cellspacing="0" border="0"><tr>' .
                '<td class="email-action-cell"><a class="email-action-link" href="' .
                self::FILE .
                '">Visite</a></td></tr></table>' .
                "\n" .
                '<p>Voir <a href="https://youtu.be/dQw4w9WgXcQ">Démo &lt;1&gt;</a> ici</p>',
            trim($html),
        );
    }
}
