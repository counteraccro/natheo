<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 *  Test pageService
 */

namespace App\Tests\Service\Admin\Content\Page;

use App\Enum\Admin\Content\Page\PageCategory;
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
}
