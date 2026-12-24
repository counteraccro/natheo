<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test du service ApiPageContentService
 */

namespace App\Tests\Service\Api\Content\Page;

use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageContentType;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Service\Api\Content\Page\ApiPageContentService;
use App\Tests\AppWebTestCase;
use League\CommonMark\Exception\CommonMarkException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiPageContentServiceTest extends AppWebTestCase
{
    /**
     * @var ApiPageContentService
     */
    private ApiPageContentService $apiPageContentService;

    public function setUp(): void
    {
        parent::setUp();
        $this->apiPageContentService = $this->container->get(ApiPageContentService::class);
    }

    /**
     * Test méthode findPublishedPageContent() : bloc d'une page publiée et active seulement
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testFindPublishedPageContent(): void
    {
        $published = $this->createPage(customData: ['disabled' => false, 'status' => PageStatus::PUBLISH->value]);
        $content = $this->createPageContent($published);
        $draft = $this->createPage(customData: ['disabled' => false, 'status' => PageStatus::DRAFT->value]);
        $draftContent = $this->createPageContent($draft);

        $this->assertEquals(
            $content->getId(),
            $this->apiPageContentService->findPublishedPageContent($content->getId())?->getId(),
        );
        $this->assertNull($this->apiPageContentService->findPublishedPageContent($draftContent->getId()));
        $this->assertNull($this->apiPageContentService->findPublishedPageContent(999999));
    }

    /**
     * Test méthode getRenderedContent() : texte en HTML, FAQ et ses réponses, listing, null si texte vide ou catégorie inconnue
     * @return void
     * @throws CommonMarkException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetRenderedContent(): void
    {
        $page = $this->createPage(customData: ['disabled' => false, 'status' => PageStatus::PUBLISH->value]);

        $text = $this->createPageContent($page);
        $this->createPageContentTranslation($text, ['locale' => 'fr', 'text' => '**gras**']);
        $this->createPageContentTranslation($text, ['locale' => 'en', 'text' => '']);
        $result = $this->apiPageContentService->getRenderedContent($text, 'fr');
        $this->assertSame(PageContentType::TEXT, $result['type']);
        $this->assertStringContainsString('<strong>gras</strong>', $result['html']);
        $this->assertNull($this->apiPageContentService->getRenderedContent($text, 'en'));

        $faq = $this->createFaq(customData: ['disabled' => false]);
        $category = $this->createFaqCategory($faq, ['disabled' => false]);
        $question = $this->createFaqQuestion($category, ['disabled' => false]);
        $this->createFaqQuestionTranslation($question, ['locale' => 'fr', 'answer' => '*réponse*']);
        $hidden = $this->createFaqQuestion($category, ['disabled' => true]);
        $this->createFaqQuestionTranslation($hidden, ['locale' => 'fr']);
        $faqContent = $this->createPageContent($page, [
            'type' => PageContentType::FAQ->value,
            'typeId' => $faq->getId(),
        ]);
        $result = $this->apiPageContentService->getRenderedContent($faqContent, 'fr');
        $this->assertSame(PageContentType::FAQ, $result['type']);
        $this->assertEquals($faq->getId(), $result['faq']->getId());
        $this->assertSame([$question->getId()], array_keys($result['answers']));
        $this->assertStringContainsString('<em>réponse</em>', $result['answers'][$question->getId()]);

        $listing = $this->createPageContent($page, [
            'type' => PageContentType::LISTING->value,
            'typeId' => PageCategory::BLOG->value,
        ]);
        $result = $this->apiPageContentService->getRenderedContent($listing, 'fr');
        $this->assertSame(PageCategory::BLOG, $result['category']);
        $this->assertNotEmpty($result['title']);

        $unknown = $this->createPageContent($page, ['type' => PageContentType::LISTING->value, 'typeId' => 999]);
        $this->assertNull($this->apiPageContentService->getRenderedContent($unknown, 'fr'));
    }

    /**
     * Test méthode getAvailablePageContents() : blocs ayant un contenu dans la langue demandée, FAQ inactive exclue
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetAvailablePageContents(): void
    {
        $page = $this->createPage(customData: ['disabled' => false, 'status' => PageStatus::PUBLISH->value]);
        $text = $this->createPageContent($page);
        $this->createPageContentTranslation($text, ['locale' => 'fr', 'text' => 'Texte']);
        $this->createPageContentTranslation($text, ['locale' => 'en', 'text' => '']);
        $faq = $this->createFaq(customData: ['disabled' => true]);
        $this->createPageContent($page, ['type' => PageContentType::FAQ->value, 'typeId' => $faq->getId()]);

        $result = $this->apiPageContentService->getAvailablePageContents($page, 'fr');
        $this->assertCount(1, $result);
        $this->assertEquals($text->getId(), $result[0]->getId());
        $this->assertSame([], $this->apiPageContentService->getAvailablePageContents($page, 'en'));
    }
}
