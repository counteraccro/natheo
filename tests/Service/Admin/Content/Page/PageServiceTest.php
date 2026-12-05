<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 *  Test pageService
 */

namespace App\Tests\Service\Admin\Content\Page;

use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Service\Admin\Content\Page\PageService;
use App\Tests\AppWebTestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class PageServiceTest extends AppWebTestCase
{
    /**
     * @var PageService
     */
    private PageService $pageService;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->pageService = $this->container->get(PageService::class);
    }

    /**
     * Test méthode getStatusStr()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetStatusStr(): void
    {
        $translator = $this->container->get(TranslatorInterface::class);

        $result = $this->pageService->getStatusStr(PageStatus::DRAFT->value);
        $this->assertIsString($result);
        $this->assertEquals($translator->trans('page.status.draft', domain: 'page'), $result);

        $result = $this->pageService->getStatusStr(PageStatus::PUBLISH->value);
        $this->assertIsString($result);
        $this->assertEquals($translator->trans('page.status.publish', domain: 'page'), $result);

        $result = $this->pageService->getStatusStr(1000);
        $this->assertIsString($result);
        $this->assertEquals($translator->trans('page.status.unknown', domain: 'page'), $result);
    }

    /**
     * Test méthode getAllCategories()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetAllCategories(): void
    {
        $result = $this->pageService->getAllCategories();
        $this->assertIsArray($result);
    }

    /**
     * Test méthode getCategoryById()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetCategoryById(): void
    {
        $translator = $this->container->get(TranslatorInterface::class);
        $result = $this->pageService->getCategoryById(PageCategory::PAGE->value);
        $this->assertIsString($result);
        $this->assertEquals($translator->trans('page.category.page', domain: 'page'), $result);

        $result = $this->pageService->getCategoryById(PageCategory::FAQ->value);
        $this->assertIsString($result);
        $this->assertEquals($translator->trans('page.category.faq', domain: 'page'), $result);
    }

    /**
     * Test méthode getFormatedListePageForInternalLink()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetFormatedListePageForInternalLink(): void
    {
        $page = $this->createPage(customData: ['disabled' => false]);
        foreach ($this->locales as $locale) {
            $this->createPageTranslation($page, ['locale' => $locale]);
        }

        $page2 = $this->createPage(customData: ['disabled' => false]);
        foreach ($this->locales as $locale) {
            $this->createPageTranslation($page2, ['locale' => $locale]);
        }

        $page3 = $this->createPage(customData: ['disabled' => true]);
        foreach ($this->locales as $locale) {
            $this->createPageTranslation($page3, ['locale' => $locale]);
        }

        $result = $this->pageService->getFormatedListePageForInternalLink('fr');
        $this->assertIsArray($result);
        $this->assertCount(2, $result);
        $this->assertArrayHasKey($page->getId(), $result);
        $this->assertArrayHasKey($page2->getId(), $result);
        $this->assertArrayHasKey('title', $result[$page->getId()]);
        $this->assertArrayHasKey('id', $result[$page->getId()]);
    }
}
