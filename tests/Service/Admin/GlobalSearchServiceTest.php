<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test du service GlobalService
 */

namespace App\Tests\Service\Admin;

use App\Entity\Admin\Content\Page\Page;
use App\Service\Admin\GlobalSearchService;
use App\Tests\AppWebTestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class GlobalSearchServiceTest extends AppWebTestCase
{
    /**
     * @var GlobalSearchService
     */
    private GlobalSearchService $searchService;

    public function setUp(): void
    {
        parent::setUp();
        $this->searchService = $this->container->get(GlobalSearchService::class);
    }

    /**
     * Test méthode globalSearch()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGlobalSearch(): void
    {
        $page = $this->createPageAllDataDefault();
        $this->createPageAllDataDefault();
        $title = $page->getPageTranslationByLocale('fr')->getTitre();

        $result = $this->searchService->globalSearch('page', $title, 1, 10);
        $this->assertIsArray($result);
        $this->assertArrayHasKey('elements', $result);
        $this->assertCount(1, $result['elements']);
        $this->assertArrayHasKey('id', $result['elements'][0]);
        $this->assertEquals($page->getId(), $result['elements'][0]['id']);

        $faq = $this->createFaqAllDataDefault();
        $this->createFaqAllDataDefault();
        $title = $faq->getFaqTranslationByLocale('fr')->getTitle();
        $result = $this->searchService->globalSearch('faq', $title, 1, 10);
        $this->assertIsArray($result);
        $this->assertArrayHasKey('elements', $result);
        $this->assertCount(1, $result['elements']);
        $this->assertArrayHasKey('id', $result['elements'][0]);
        $this->assertEquals($faq->getId(), $result['elements'][0]['id']);
        $this->assertSame('/admin/fr/faqs/' . $faq->getId(), $result['elements'][0]['urls']['edit']);

        $menu = $this->createMenuAllDataDefault();
        $this->createMenuAllDataDefault();
        $title = $menu->getName();
        $result = $this->searchService->globalSearch('menu', $title, 1, 10);
        $this->assertIsArray($result);
        $this->assertArrayHasKey('elements', $result);
        $this->assertCount(1, $result['elements']);
        $this->assertArrayHasKey('id', $result['elements'][0]);
        $this->assertEquals($menu->getId(), $result['elements'][0]['id']);
        $this->assertSame('/admin/fr/menus/' . $menu->getId(), $result['elements'][0]['urls']['edit']);

        $tag = $this->createTag();
        foreach ($this->locales as $locale) {
            $this->createTagTranslation($tag, ['locale' => $locale]);
        }

        $tag2 = $this->createTag();
        foreach ($this->locales as $locale) {
            $this->createTagTranslation($tag2, ['locale' => $locale]);
        }

        $result = $this->searchService->globalSearch('tag', '', 1, 10);
        $this->assertIsArray($result);
        $this->assertArrayHasKey('elements', $result);
        // 2 tags créés ici + 2 par appel à createPageAllDataDefault()
        $this->assertCount(6, $result['elements']);
        $this->assertCount(6, array_unique(array_column($result['elements'], 'id')));
        $verif = false;
        foreach ($result['elements'] as $tagElement) {
            if ($tagElement['id'] == $tag->getId()) {
                $verif = true;
                $this->assertSame('/admin/fr/tags/' . $tag->getId(), $tagElement['urls']['edit']);
            }
        }
        $this->assertTrue($verif);

        $user = $this->createUser();
        $this->createUserAdmin();
        $result = $this->searchService->globalSearch('user', $user->getEmail(), 1, 10);
        $this->assertIsArray($result);
        $this->assertArrayHasKey('elements', $result);
        $this->assertCount(1, $result['elements']);
        $this->assertArrayHasKey('id', $result['elements'][0]);
        $this->assertEquals($user->getId(), $result['elements'][0]['id']);

        $result = $this->searchService->globalSearch('inconnu', '', 1, 10);
        $this->assertArrayHasKey('error', $result);
        $this->assertSame(0, $result['total']);
        $this->assertSame([], $result['elements']);
    }

    /**
     * Test méthode globalSearch() : contenus sans auteur trouvés, auteur affiché « Utilisateur supprimé »
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGlobalSearchDeletedAuthor(): void
    {
        $page = $this->createPageAllDataDefault();
        $faq = $this->createFaqAllDataDefault();
        $menu = $this->createMenuAllDataDefault();
        foreach ([$page, $faq, $menu] as $content) {
            $content->setUser(null);
            $this->persistAndFlush($content);
        }

        $searches = [
            'page' => $page->getPageTranslationByLocale('fr')->getTitre(),
            'faq' => $faq->getFaqTranslationByLocale('fr')->getTitle(),
            'menu' => $menu->getName(),
        ];
        foreach ($searches as $entity => $search) {
            $result = $this->searchService->globalSearch($entity, $search, 1, 10);
            $this->assertCount(1, $result['elements'], $entity);
            $this->assertSame('Utilisateur supprimé', $result['elements'][0]['author'], $entity);
        }
    }
}
