<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests des références aux carrousels dans les textes Markdown
 */

namespace App\Tests\Service\Global\Markdown\Carousel;

use App\Service\Global\Markdown\Carousel\CarouselBlockRenderer;
use App\Service\Global\Markdown\Carousel\CarouselReference;
use App\Service\Global\MarkdownService;
use League\CommonMark\Exception\CommonMarkException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CarouselReferenceTest extends TestCase
{
    /**
     * Textes où la référence au carrousel 3 donne un repère
     * @return array<string, array{string}>
     */
    public static function references(): array
    {
        return [
            'seule' => ['[[carousel:3]]'],
            'entre deux paragraphes' => ["Avant\n\n[[carousel:3]]\n\nAprès"],
            'espaces autour' => ["  [[carousel:3]]  \n"],
            'suivie d\'une ligne de texte' => ["[[carousel:3]]\nAprès"],
            'après un titre' => ["# Titre\n[[carousel:3]]"],
            'dans une citation' => ["> Avant\n>\n> [[carousel:3]]"],
            'dans une liste' => ["- Avant\n\n  [[carousel:3]]\n- Après"],
        ];
    }

    /**
     * Textes où la référence reste du texte
     * @return array<string, array{string}>
     */
    public static function plainTexts(): array
    {
        return [
            'dans une phrase' => ['Voir [[carousel:3]] ici'],
            'début de ligne' => ['[[carousel:3]] et du texte'],
            'suite d\'un paragraphe' => ["Avant\n[[carousel:3]]"],
            'bloc de code' => ["```\n[[carousel:3]]\n```"],
            'code en retrait' => ['    [[carousel:3]]'],
            'code' => ['`[[carousel:3]]`'],
            'tableau' => ["| a |\n|---|\n| [[carousel:3]] |"],
            'échappée' => ['\[\[carousel:3\]\]'],
        ];
    }

    /**
     * @param string $markdown
     * @return void
     * @throws CommonMarkException
     */
    #[DataProvider('references')]
    public function testMarker(string $markdown): void
    {
        $service = new MarkdownService();
        $html = $service->convertMarkdownToHtml($markdown, carouselIds: [3]);
        $this->assertStringContainsString(CarouselBlockRenderer::marker(3), $html);
        $this->assertStringNotContainsString('[[', $html);
        $this->assertSame(str_contains($markdown, 'Après'), str_contains($html, 'Après'));

        $hidden = $service->convertMarkdownToHtml($markdown, carouselIds: [30]);
        $this->assertStringNotContainsString('carousel', $hidden);
    }

    /**
     * @param string $markdown
     * @return void
     * @throws CommonMarkException
     */
    #[DataProvider('plainTexts')]
    public function testPlainText(string $markdown): void
    {
        $html = (new MarkdownService())->convertMarkdownToHtml($markdown, carouselIds: [3]);
        $this->assertStringContainsString('[[carousel:3]]', $html);
        $this->assertStringNotContainsString('data-carousel-id', $html);
    }

    /**
     * Commentaire, email et texte sans liste de carrousels
     * @return void
     * @throws CommonMarkException
     */
    public function testOutsideContents(): void
    {
        $service = new MarkdownService();
        $expected = '<p>[[carousel:3]]</p>';
        $this->assertSame($expected, trim($service->convertMarkdownToHtml('[[carousel:3]]')));
        $this->assertSame($expected, trim($service->convertMarkdownToHtml('[[carousel:3]]', true, [3])));
        $this->assertSame($expected, trim($service->convertMarkdownToMailHtml('[[carousel:3]]')));
    }

    /**
     * Numéro nul, trop grand ou invalide
     * @return void
     * @throws CommonMarkException
     */
    public function testInvalidId(): void
    {
        foreach (['0', '03', '9999999999', '-3', 'a'] as $id) {
            $markdown = '[[carousel:' . $id . ']]';
            $this->assertSame([], CarouselReference::findIds($markdown));
            $html = (new MarkdownService())->convertMarkdownToHtml($markdown, carouselIds: [0, 3]);
            $this->assertStringContainsString($markdown, $html);
        }
    }

    /**
     * @return void
     */
    public function testFormat(): void
    {
        $this->assertSame('[[carousel:3]]', CarouselReference::format(3));
        $this->assertSame(3, CarouselReference::parseLine(CarouselReference::format(3)));
    }

    /**
     * @return void
     */
    public function testFindIds(): void
    {
        $markdown = "[[carousel:30]]\n\n[[carousel:3]]\n\nTexte [[carousel:30]]";
        $this->assertSame([30, 3], CarouselReference::findIds($markdown));
        $this->assertSame([], CarouselReference::findIds('Aucun carrousel'));
    }

    /**
     * @return void
     */
    public function testStrip(): void
    {
        $this->assertSame(
            "Avant\n\n\n\n\n\nVoir [[carousel:4]] ici",
            CarouselReference::strip("Avant\n\n[[carousel:3]]\n\n> [[carousel:4]]\n\nVoir [[carousel:4]] ici"),
        );
        $this->assertSame("\n\n", CarouselReference::strip("1. [[carousel:3]]\n* [[carousel:3]]\n"));
        $this->assertSame("Avant\r\n\n", CarouselReference::strip("Avant\r\n[[carousel:3]]\r\n"));
    }
}
