<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de GET /page_contents/{id} pour des carrousels cités par un texte ou une réponse de FAQ
 */

namespace App\Tests\Api\V2\Content\Page;

use App\Api\V2\Resource\Content\Page\PageContent as PageContentResource;
use App\Entity\Admin\Content\Carousel\Carousel;
use App\Entity\Admin\Content\Page\PageContent;
use App\Enum\Admin\Content\Page\PageContentType;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Service\Global\Markdown\Carousel\CarouselBlockRenderer;
use App\Tests\Api\V2\AppApiV2TestCase;

class PageContentTextCarouselTest extends AppApiV2TestCase
{
    /**
     * @return void
     */
    protected function tearDown(): void
    {
        $this->clearMediaStorage();
        parent::tearDown();
    }

    /**
     * Repères dans le HTML et carrousels de la langue demandée, dans l'ordre du texte et sans doublon
     * @return void
     */
    public function testText(): void
    {
        $first = $this->createCarousel(null, 'Vues', [$this->createMedia()]);
        $second = $this->createCarousel(null, 'Thèmes', [$this->createMedia()]);
        $block = $this->createTextBlock(
            sprintf(
                "Avant\n\n[[carousel:%d]]\n\nEntre\n\n[[carousel:%d]]\n\n[[carousel:%1\$d]]",
                $second->getId(),
                $first->getId(),
            ),
        );

        $content = $this->read($block, 'fr');
        $this->assertSame(2, substr_count($content['html'], CarouselBlockRenderer::marker((int) $second->getId())));
        $this->assertSame(1, substr_count($content['html'], CarouselBlockRenderer::marker((int) $first->getId())));
        $this->assertSame([$second->getId(), $first->getId()], array_column($content['carousels'], 'id'));
        $this->assertSame(['Thèmes', 'Vues'], array_column($content['carousels'], 'title'));
        $this->assertCount(1, $content['carousels'][0]['images']);

        $this->assertSame(['Thèmes en', 'Vues en'], array_column($this->read($block, 'en')['carousels'], 'title'));
        $this->assertSame(['Thèmes es', 'Vues es'], array_column($this->read($block, 'es')['carousels'], 'title'));
    }

    /**
     * Carrousel désactivé, sans image visible ou inconnu : ni repère ni référence, et bloc retiré s'il ne montre rien d'autre ; référence dans du code en texte
     * @return void
     */
    public function testUnavailable(): void
    {
        $media = $this->createMedia();
        $trashed = $this->createMedia();
        $trashed->setTrashedAt(new \DateTimeImmutable());
        $this->em->flush();
        $visible = $this->createCarousel(null, 'Vues', [$media]);
        $ids = [
            $this->createCarousel(null, 'Désactivé', [$media], ['disabled' => true])->getId(),
            $this->createCarousel(null, 'Vide')->getId(),
            $this->createCarousel(null, 'Jeté', [$trashed])->getId(),
            999999,
        ];
        $text = implode("\n\n", array_map(fn(int $id) => '[[carousel:' . $id . ']]', $ids));

        $content = $this->read($this->createTextBlock("Avant\n\n" . $text), 'fr');
        $this->assertSame(['<p>Avant</p>', []], [trim($content['html']), $content['carousels']]);

        $hidden = $this->createTextBlock($text);
        $this->assertProblem($this->requestV2('GET', '/page_contents/' . $hidden->getId() . '?locale=fr'), 404);
        $page = '/pages/' . $hidden->getPage()->getId() . '?locale=fr';
        $this->assertSame([], $this->decode($this->requestV2('GET', $page))['contents']);
        $only = $this->createTextBlock('[[carousel:' . $visible->getId() . ']]');
        $this->assertCount(1, $this->read($only, 'fr')['carousels']);

        $content = $this->read($this->createTextBlock('`[[carousel:' . $visible->getId() . ']]`'), 'fr');
        $this->assertStringContainsString('[[carousel:', $content['html']);
        $this->assertSame([], $content['carousels']);
    }

    /**
     * Carrousel de deux réponses envoyé une fois, celui d'une question désactivée absent
     * @return void
     */
    public function testFaq(): void
    {
        $carousel = $this->createCarousel(null, 'Vues', [$this->createMedia()]);
        $hidden = $this->createCarousel(null, 'Caché', [$this->createMedia()]);
        $faq = $this->createFaq(customData: ['disabled' => false]);
        $category = $this->createFaqCategory($faq, ['disabled' => false]);
        foreach ([[$carousel, false], [$carousel, false], [$hidden, true]] as [$cited, $disabled]) {
            $question = $this->createFaqQuestion($category, ['disabled' => $disabled]);
            foreach ($this->locales as $locale) {
                $this->createFaqQuestionTranslation($question, [
                    'locale' => $locale,
                    'answer' => "Réponse\n\n[[carousel:" . $cited->getId() . ']]',
                ]);
            }
        }
        $block = $this->createBlock(PageContentType::FAQ, (int) $faq->getId());
        $this->em->clear();

        $content = $this->read($block, 'fr');
        $this->assertSame([$carousel->getId()], array_column($content['carousels'], 'id'));
        $answers = array_column($content['categories'][0]['questions'], 'answer');
        $this->assertCount(2, $answers);
        foreach ($answers as $answer) {
            $this->assertStringContainsString(CarouselBlockRenderer::marker((int) $carousel->getId()), $answer);
        }
    }

    /**
     * Autant de requêtes pour un carrousel que pour dix
     * @return void
     */
    public function testQueryCount(): void
    {
        $counts = [];
        foreach ([1, 10] as $size) {
            $carousels = array_map(
                fn(int $i): Carousel => $this->createCarousel(null, 'Vues ' . $i, [$this->createMedia()]),
                range(1, $size),
            );
            $block = $this->createTextBlock(
                implode("\n\n", array_map(fn(Carousel $item) => '[[carousel:' . $item->getId() . ']]', $carousels)),
            );
            $this->em->clear();
            $this->client->enableProfiler();
            $this->assertCount($size, $this->read($block, 'fr')['carousels']);
            $counts[] = $this->client->getProfile()->getCollector('db')->getQueryCount();
        }
        $this->assertSame($counts[0], $counts[1]);
    }

    /**
     * Contenu d'un bloc, réponse vérifiée par son schéma
     * @param PageContent $block
     * @param string $locale
     * @return array<string, mixed>
     */
    private function read(PageContent $block, string $locale): array
    {
        $response = $this->requestV2('GET', '/page_contents/' . $block->getId() . '?locale=' . $locale);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(PageContentResource::class);
        return $this->decode($response)['content'];
    }

    /**
     * Bloc texte, identique dans chaque langue
     * @param string $text
     * @return PageContent
     */
    private function createTextBlock(string $text): PageContent
    {
        $block = $this->createBlock(PageContentType::TEXT);
        foreach ($this->locales as $locale) {
            $this->createPageContentTranslation($block, ['locale' => $locale, 'text' => $text]);
        }
        return $block;
    }

    /**
     * Bloc d'une nouvelle page publiée
     * @param PageContentType $type
     * @param int|null $typeId
     * @return PageContent
     */
    private function createBlock(PageContentType $type, ?int $typeId = null): PageContent
    {
        $page = $this->createPage(customData: ['status' => PageStatus::PUBLISH->value, 'disabled' => false]);
        foreach ($this->locales as $locale) {
            $this->createPageTranslation($page, ['locale' => $locale]);
        }
        return $this->createPageContent($page, ['type' => $type->value, 'typeId' => $typeId]);
    }
}
