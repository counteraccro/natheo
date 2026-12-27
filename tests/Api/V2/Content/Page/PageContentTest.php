<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Tests de la ressource PageContent de l'API v2
 */

namespace App\Tests\Api\V2\Content\Page;

use App\Api\V2\Resource\Content\Page\PageContent as PageContentResource;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageContentType;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Service\Global\Media\MediaStorage;
use App\Service\Global\Media\MediaUrlBuilder;
use App\Tests\Api\V2\AppApiV2TestCase;
use App\Tests\Helper\Media\TestImage;

class PageContentTest extends AppApiV2TestCase
{
    /**
     * Rendu des blocs texte (HTML), FAQ (structure) et listing (catégorie + URL de la liste)
     * @return void
     */
    public function testRenderedContent(): void
    {
        $page = $this->createPageAllDataDefault();
        $listing = $this->createPageContent($page, [
            'type' => PageContentType::LISTING->value,
            'typeId' => PageCategory::EVENEMENT->value,
        ]);

        foreach ($page->getPageContents() as $pageContent) {
            $content = $this->decode($this->requestV2('GET', '/page_contents/' . $pageContent->getId() . '?locale=fr'));
            $this->assertMatchesResourceItemJsonSchema(PageContentResource::class);
            $this->assertEquals('/api/v2/page_contents/' . $pageContent->getId(), $content['@id']);
            $this->assertEquals($pageContent->getRenderBlock(), $content['position']);

            match ($pageContent->getType()) {
                PageContentType::TEXT->value => $this->assertStringContainsString('<p>', $content['content']['html']),
                PageContentType::FAQ->value => $this->assertEquals(
                    ['@type', 'title', 'categories', 'carousels'],
                    array_keys($content['content']),
                ),
                default => null,
            };
        }

        $content = $this->decode($this->requestV2('GET', '/page_contents/' . $listing->getId() . '?locale=fr'));
        $this->assertMatchesResourceItemJsonSchema(PageContentResource::class);
        $this->assertEquals('listing', $content['type']);
        $this->assertEquals('evenement', $content['content']['category']);
        $this->assertEquals(
            $this->translator->trans(
                'page.content.listing.title',
                ['category' => $this->translator->trans('page.category.event', domain: 'page')],
                domain: 'page',
                locale: 'fr',
            ),
            $content['content']['title'],
        );
        $this->assertEquals('/api/v2/pages?category=evenement&locale=fr', $content['content']['pages']);
    }

    /**
     * Bloc sans contenu dans la langue demandée ou FAQ désactivée : absent de la page et 404
     * @return void
     */
    public function testUnavailableContent(): void
    {
        $page = $this->createPage(customData: ['status' => PageStatus::PUBLISH->value, 'disabled' => false]);
        foreach ($this->locales as $locale) {
            $this->createPageTranslation($page, ['locale' => $locale]);
        }
        $text = $this->createPageContent($page);
        $this->createPageContentTranslation($text, ['locale' => 'fr', 'text' => 'Texte']);
        $this->createPageContentTranslation($text, ['locale' => 'en', 'text' => '']);
        $faq = $this->createPageContent($page, [
            'type' => PageContentType::FAQ->value,
            'typeId' => $this->createFaq(customData: ['disabled' => true])->getId(),
        ]);

        $ids = fn(string $locale) => array_column(
            $this->decode($this->requestV2('GET', '/pages/' . $page->getId() . '?locale=' . $locale))['contents'],
            'id',
        );
        $this->assertEquals([$text->getId()], $ids('fr'));
        $this->assertEquals([], $ids('en'));

        $this->assertEquals(
            200,
            $this->requestV2('GET', '/page_contents/' . $text->getId() . '?locale=fr')->getStatusCode(),
        );
        $this->assertProblem($this->requestV2('GET', '/page_contents/' . $text->getId() . '?locale=en'), 404);
        $this->assertProblem($this->requestV2('GET', '/page_contents/' . $faq->getId() . '?locale=fr'), 404);
    }

    /**
     * Vidéos d'un bloc texte et d'une réponse de FAQ : lecteur avec la couverture de la médiathèque,
     * figure YouTube sans iframe
     * @return void
     */
    public function testRenderedVideos(): void
    {
        try {
            $media = $this->createMedia(content: 'video', fileName: 'visite.mp4');
            $cover = TestImage::file(TestImage::png());
            $this->container->get(MediaStorage::class)->storeCover($media->getPath(), $cover);
            @unlink($cover);
            $urlBuilder = $this->container->get(MediaUrlBuilder::class);
            $video = $urlBuilder->path($media->getPath());
            $poster = $urlBuilder->thumbnailUrl($media->getPath());

            $page = $this->createPage(customData: ['status' => PageStatus::PUBLISH->value, 'disabled' => false]);
            $this->createPageTranslation($page, ['locale' => 'fr']);
            $text = $this->createPageContent($page);
            $this->createPageContentTranslation($text, [
                'locale' => 'fr',
                'text' => '![Visite](' . $video . ")\n\n![Présentation](https://youtu.be/dQw4w9WgXcQ)",
            ]);
            $faq = $this->createFaq(customData: ['disabled' => false]);
            $this->createFaqQuestionTranslation(
                $this->createFaqQuestion(
                    $this->createFaqCategory($faq, customData: ['disabled' => false]),
                    customData: [
                        'disabled' => false,
                    ],
                ),
                ['locale' => 'fr', 'answer' => '![Visite](' . $video . ')'],
            );
            $faqBlock = $this->createPageContent($page, [
                'type' => PageContentType::FAQ->value,
                'typeId' => $faq->getId(),
                'renderOrder' => 2,
            ]);

            $html = $this->decode($this->requestV2('GET', '/page_contents/' . $text->getId() . '?locale=fr'))[
                'content'
            ]['html'];
            $this->assertMatchesResourceItemJsonSchema(PageContentResource::class);
            $this->assertStringContainsString('poster="' . $poster . '" src="' . $video . '"', $html);
            $this->assertStringContainsString('data-video-provider="youtube" data-video-id="dQw4w9WgXcQ"', $html);
            $this->assertStringNotContainsString('<iframe', $html);

            $content = $this->decode($this->requestV2('GET', '/page_contents/' . $faqBlock->getId() . '?locale=fr'));
            $this->assertStringContainsString(
                'poster="' . $poster . '"',
                $content['content']['categories'][0]['questions'][0]['answer'],
            );
        } finally {
            $this->clearMediaStorage();
        }
    }

    /**
     * HTML d'un bloc texte et d'une réponse de FAQ servi sans script, mise en forme gardée
     * @return void
     */
    public function testFilteredHtml(): void
    {
        $text = '<p class="note">Texte</p><script>alert(1)</script><img src="/a.png" onerror="alert(2)">';
        $page = $this->createPage(customData: ['status' => PageStatus::PUBLISH->value, 'disabled' => false]);
        $this->createPageTranslation($page, ['locale' => 'fr']);
        $textBlock = $this->createPageContent($page);
        $this->createPageContentTranslation($textBlock, ['locale' => 'fr', 'text' => $text]);
        $faq = $this->createFaq(customData: ['disabled' => false]);
        $category = $this->createFaqCategory($faq, customData: ['disabled' => false]);
        $question = $this->createFaqQuestion($category, customData: ['disabled' => false]);
        $this->createFaqQuestionTranslation($question, ['locale' => 'fr', 'answer' => $text]);
        $faqBlock = $this->createPageContent($page, [
            'type' => PageContentType::FAQ->value,
            'typeId' => $faq->getId(),
            'renderOrder' => 2,
        ]);

        $read = fn(int $id) => $this->decode($this->requestV2('GET', '/page_contents/' . $id . '?locale=fr'))[
            'content'
        ];
        $htmls = [
            $read($textBlock->getId())['html'],
            $read($faqBlock->getId())['categories'][0]['questions'][0]['answer'],
        ];
        foreach ($htmls as $html) {
            $this->assertStringContainsString('<p class="note">Texte</p>', $html);
            $this->assertStringContainsString('<img src="/a.png" />', $html);
            $this->assertStringNotContainsString('alert', $html);
        }
    }

    /**
     * Bloc d'une page au statut brouillon ou inexistant : 404
     * @return void
     */
    public function testNotVisible(): void
    {
        $draft = $this->createPageAllDataDefault();
        $draft->setStatus(PageStatus::DRAFT->value);
        $this->persistAndFlush($draft);

        $this->assertProblem(
            $this->requestV2('GET', '/page_contents/' . $draft->getPageContents()->first()->getId()),
            404,
        );
        $this->assertProblem($this->requestV2('GET', '/page_contents/999999999'), 404);
    }
}
