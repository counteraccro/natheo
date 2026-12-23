<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Test MarkdownService
 */
namespace App\Tests\Service\Global;

use App\Service\Global\MarkdownService;
use App\Tests\AppWebTestCase;
use League\CommonMark\Exception\CommonMarkException;

class MarkdownServiceTest extends AppWebTestCase
{
    /**
     * Test méthode convertMarkdownToHtml()
     * @return void
     * @throws CommonMarkException
     */
    public function testConvertMarkdownToHtml(): void
    {
        $markdown = new MarkdownService();

        $result = $markdown->convertMarkdownToHtml('Je suis un **test gras** et *italique*');
        $this->assertStringContainsString('<strong>test gras</strong>', $result);
        $this->assertStringContainsString('<em>italique</em>', $result);

        // Mode par défaut (pages, mails) : HTML et attributs personnalisés conservés
        $result = $markdown->convertMarkdownToHtml("<span>html</span>\n\n# Titre {.ma-classe}");
        $this->assertStringContainsString('<span>html</span>', $result);
        $this->assertStringContainsString('class="ma-classe"', $result);
    }

    /**
     * Test méthode convertMarkdownToHtml() en mode strict
     * @return void
     * @throws CommonMarkException
     */
    public function testConvertMarkdownToHtmlStrict(): void
    {
        $markdown = new MarkdownService();

        $result = $markdown->convertMarkdownToHtml(
            "**gras** <script>alert(1)</script> [clic](javascript:alert(2))\n\n# Titre {onclick=alert(3)}",
            true,
        );
        $this->assertStringContainsString('<strong>gras</strong>', $result);
        $this->assertStringContainsString('&lt;script&gt;', $result);
        $this->assertStringNotContainsString('<script', $result);
        $this->assertStringNotContainsString('javascript:', $result);
        $this->assertStringContainsString('<h1>Titre {onclick=alert(3)}</h1>', $result);
    }

    /**
     * Texte du site : scripts, formulaires et adresses exécutables retirés, mise en forme gardée
     * @return void
     * @throws CommonMarkException
     */
    public function testConvertMarkdownToHtmlSanitized(): void
    {
        $html = (new MarkdownService())->convertMarkdownToHtml(
            <<<'MARKDOWN'
            <img src="/a.png" onerror="alert(1)">

            [lien](javascript:alert(2)) <a href="java&#10;script:alert(3)">html</a>

            <svg onload="alert(4)"></svg><iframe src="https://example.org"></iframe>

            <form action="https://example.org"><input name="alert"></form>

            <p class="note" style="color: red" id="ancre">Texte <u>gardé</u></p>

            ![Image](/b.png){.image-medium}

            <script>alert(5)</script>
            MARKDOWN
            ,
        );

        foreach (['alert', 'onerror', 'onload', 'script', '<svg', '<iframe', '<form', '<input'] as $removed) {
            $this->assertStringNotContainsString($removed, $html);
        }
        $this->assertStringContainsString('<img src="/a.png" />', $html);
        $this->assertStringContainsString(
            '<p class="note" style="color: red" id="ancre">Texte <u>gardé</u></p>',
            $html,
        );
        $this->assertStringContainsString('class="image-medium"', $html);
    }

    /**
     * Contenu légitime d'un texte du site rendu sans changement par le filtre
     * @return void
     * @throws CommonMarkException
     */
    public function testConvertMarkdownToHtmlKeepsContent(): void
    {
        $kept = [
            '<p hidden>Masqué</p>',
            '<p><a name="prix"></a><a href="#prix">Prix</a></p>',
            '<p><a href="/plaquette.pdf" download>Plaquette</a> <a href="sms:+33600000000">SMS</a></p>',
            '<p><a href="tel:+33100000000">Appeler</a> <a href="mailto:a@natheo.test">Écrire</a></p>',
            '<ol><li value="3">Trois</li></ol>',
            '<p><progress max="10" value="4">4 sur 10</progress></p>',
            '<details open><summary>Plus</summary>Détail</details>',
            '<table class="grille"><tr><td colspan="2" style="text-align: center">Case</td></tr></table>',
            '<p><video controls poster="/c.png"><source src="/v.mp4" type="video/mp4" /></video></p>',
            '<p><img src="/a.png" srcset="/a.png 1x, /b.png 2x" alt="Image" loading="lazy" /></p>',
            '<p style="background-position: center; color: red" aria-labelledby="titre">Texte</p>',
        ];
        $markdown = new MarkdownService();
        // « <video hidden> » et « <video hidden=""> » ont le même sens
        $normalize = fn(string $html) => preg_replace('/=""|<\/?tbody>/', '', trim(html_entity_decode($html)));
        foreach ($kept as $html) {
            $this->assertSame($html, $normalize($markdown->convertMarkdownToHtml($html)));
        }
        $this->assertStringContainsString('Commander', $markdown->convertMarkdownToHtml('<button>Commander</button>'));
    }

    /**
     * Attribut style : ni positionnement ni ressource externe, même écrits de façon détournée
     * @return void
     * @throws CommonMarkException
     */
    public function testConvertMarkdownToHtmlStyle(): void
    {
        $markdown = new MarkdownService();
        $html = $markdown->convertMarkdownToHtml('<p style="color: red; position: fixed; margin: 0">Texte</p>');
        $this->assertStringContainsString('style="color: red; margin: 0"', $html);

        $removed = [
            'POSITION :absolute',
            'background: url(https://example.org/a.png)',
            'background: image-set(&quot;https://example.org/a.png&quot; 1x)',
            'pos\69tion: fixed',
            '/*;*/position: fixed',
            'a{}position: fixed',
        ];
        foreach ($removed as $style) {
            $html = $markdown->convertMarkdownToHtml('<p style="' . $style . '">Texte</p>');
            $this->assertStringContainsString('<p>Texte</p>', $html, $style);
        }
    }

    /**
     * Test méthode convertMarkdownToText()
     * @return void
     * @throws CommonMarkException
     */
    public function testConvertMarkdownToText(): void
    {
        $markdown = new MarkdownService();

        $result = $markdown->convertMarkdownToText("**x<y** et `<div>`\n\n[lien](javascript:alert(1))");
        $this->assertEquals('x<y et <div> lien', $result);
    }

    /**
     * Partie texte d'un email : paragraphes, retours à la ligne, adresse des liens, entités décodées
     * @return void
     */
    public function testConvertMailHtmlToText(): void
    {
        $markdown = new MarkdownService();
        $html = $markdown->convertMarkdownToMailHtml(
            "Bonjour **Camille**,  \nligne 2\n\n[Choisir](https://natheo.test/a?b=1&c=2)\n\n<https://natheo.test>\n\nx &lt; y",
        );

        $this->assertSame(
            "Bonjour Camille,\nligne 2\n\nChoisir (https://natheo.test/a?b=1&c=2)\n\nhttps://natheo.test\n\nx < y\n\nSignature",
            $markdown->convertMailHtmlToText($html . '<hr />Signature'),
        );
    }

    /**
     * Email : un lien seul dans son paragraphe devient un bouton, un lien dans une phrase reste un lien
     * @return void
     */
    public function testConvertMarkdownToMailHtmlAction(): void
    {
        $html = (new MarkdownService())->convertMarkdownToMailHtml(
            "[Choisir](https://natheo.test/a)\n\nVoir [le site](https://natheo.test).",
        );
        $this->assertStringContainsString(
            '<td class="email-action-cell"><a class="email-action-link" href="https://natheo.test/a">Choisir</a></td>',
            $html,
        );
        $this->assertStringContainsString('<p>Voir <a href="https://natheo.test">le site</a>.</p>', $html);
    }
}
