<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de GET /admin/pages/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Page;

use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Comment\CommentStatus;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageContentType;
use App\Enum\Admin\Content\Page\PageMeta;
use App\Enum\Admin\Content\Page\PageRender;
use App\Enum\Admin\Content\Page\PageStatistics;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Content\Page\PageValidationStatus;
use App\Enum\Admin\Module\CoreModuleId;
use App\Service\Admin\Module\ModuleActivationService;

class AdminPageGetTest extends AdminPageTestCase
{
    /**
     * Contenu, métas par langue, blocs de chaque type dans l'ordre des emplacements, tags, menus et état
     * @return void
     */
    public function testGet(): void
    {
        $headers = $this->contributorHeaders($user);
        $page = $this->createTitledPage($user, 'Accueil', [
            'category' => PageCategory::ARTICLE->value,
            'render' => PageRender::TWO_TWO_BLOCK->value,
            'headerImg' => '/assets/medias/entete.webp',
            'isOpenComment' => true,
            'ruleComment' => CommentStatus::MODERATE->value,
        ]);
        foreach (
            [PageMeta::DESCRIPTION->value => 'Description', PageMeta::AUTHOR->value => 'Auteur']
            as $name => $value
        ) {
            $meta = $this->createPageMeta($page, ['name' => $name]);
            $this->createPageMetaTranslation($meta, ['locale' => 'fr', 'value' => $value]);
        }

        $faq = $this->createFaq(null, ['disabled' => false]);
        $this->createFaqTranslation($faq, ['locale' => 'fr', 'title' => 'Questions']);
        $this->createPageContent($page, [
            'renderBlock' => 4,
            'type' => PageContentType::LISTING->value,
            'typeId' => PageCategory::BLOG->value,
        ]);
        $text = $this->createPageContent($page, ['renderBlock' => 1, 'type' => PageContentType::TEXT->value]);
        $this->createPageContentTranslation($text, ['locale' => 'fr', 'text' => '# Bonjour']);
        $this->createPageContentTranslation($text, ['locale' => 'en', 'text' => '# Hello']);
        $this->createPageContent($page, [
            'renderBlock' => 2,
            'type' => PageContentType::FAQ->value,
            'typeId' => $faq->getId(),
        ]);
        $this->createPageContent($page, [
            'renderBlock' => 3,
            'type' => PageContentType::FAQ->value,
            'typeId' => 999999,
        ]);

        $tag = $this->createTag(null, ['color' => '#123456', 'disabled' => false]);
        $this->createTagTranslation($tag, ['locale' => 'fr', 'label' => 'Actualité']);
        $this->createPageTag($page, $tag);
        $menu = $this->createMenu(null, ['name' => 'Haut']);
        $this->createPageMenu($page, $menu);
        $this->createComment($page);
        $this->createPageStatistique($page, ['key' => PageStatistics::NB_READ->value, 'value' => '12']);

        $response = $this->requestV2('GET', '/admin/pages/' . $page->getId(), headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminPage::class);
        $this->assertNotNull($response->headers->get('ETag'));
        $item = $this->decode($response);

        $this->assertSame(
            ['Accueil', 'publish', 'article', 'two_two_block', '/assets/medias/entete.webp', 12, 1, false],
            [
                $item['title'],
                $item['status'],
                $item['category'],
                $item['render'],
                $item['headerImage'],
                $item['readCount'],
                $item['commentCount'],
                $item['hasDraft'],
            ],
        );
        $this->assertSame(['open' => true, 'rule' => 'moderate'], array_diff_key($item['comments'], ['@type' => 0]));
        $this->assertSame(
            ['id' => $user->getId(), 'login' => $user->getLogin()],
            array_diff_key($item['author'], ['@type' => 0]),
        );
        $this->assertSame(['fr', 'en', 'es'], array_column($item['translations'], 'locale'));
        $this->assertSame(
            ['description' => 'Description', 'keywords' => '', 'author' => 'Auteur', 'copyright' => ''],
            array_diff_key($item['translations'][0]['metas'], ['@type' => 0]),
        );
        $this->assertSame('', $item['translations'][1]['metas']['description']);

        $this->assertSame([1, 2, 3, 4], array_column($item['blocks'], 'slot'));
        $this->assertSame(['text', 'faq', 'faq', 'listing'], array_column($item['blocks'], 'type'));
        $this->assertSame($text->getId(), $item['blocks'][0]['id']);
        $this->assertSame(
            [['fr', '# Bonjour'], ['en', '# Hello'], ['es', '']],
            array_map(fn(array $row) => [$row['locale'], $row['text']], $item['blocks'][0]['content']['translations']),
        );
        $this->assertSame(
            ['id' => $faq->getId(), 'title' => 'Questions', 'disabled' => false],
            array_diff_key($item['blocks'][1]['content']['faq'], ['@type' => 0]),
        );
        $this->assertNull($item['blocks'][2]['content']['faq']);
        $this->assertSame('blog', $item['blocks'][3]['content']['category']);

        $this->assertSame(['Actualité'], array_column($item['tags'], 'label'));
        $this->assertSame([$menu->getId()], array_column($item['menus'], 'id'));
        $this->assertSame(
            ['status' => 'none', 'user' => null, 'at' => null, 'comment' => null],
            array_diff_key($item['validation'], ['@type' => 0]),
        );
        $this->assertSame(
            ['publish' => true, 'submit' => false, 'validate' => false],
            array_diff_key($item['can'], ['@type' => 0]),
        );
        $this->assertSame(
            [
                ['fr', '/fr/article/accueil', '/fr/article/accueil?preview=1'],
                ['en', '/en/article/accueil-en', '/en/article/accueil-en?preview=1'],
                ['es', '/es/article/accueil-es', '/es/article/accueil-es?preview=1'],
            ],
            array_map(fn(array $link) => [$link['locale'], $link['url'], $link['preview']], $item['links']),
        );

        $item = $this->decode(
            $this->requestV2('GET', '/admin/pages/' . $page->getId() . '?locale=en', headers: $headers),
        );
        $this->assertSame('Accueil en', $item['title']);
    }

    /**
     * Une page jamais publiée n'a pas d'adresse en ligne ; une langue sans traduction n'a pas d'adresse
     * @return void
     */
    public function testLinksOfDraft(): void
    {
        $headers = $this->contributorHeaders($user);
        $page = $this->createPage($user, [
            'status' => PageStatus::DRAFT->value,
            'category' => PageCategory::PAGE->value,
        ]);
        $this->createPageTranslation($page, ['locale' => 'fr', 'titre' => 'Projet', 'url' => 'projet']);

        $item = $this->decode($this->requestV2('GET', '/admin/pages/' . $page->getId(), headers: $headers));
        $this->assertSame(
            [['fr', null, '/fr/page/projet?preview=1']],
            array_map(fn(array $link) => [$link['locale'], $link['url'], $link['preview']], $item['links']),
        );
        $this->assertSame(['fr'], array_column($item['translations'], 'locale'));
        $this->assertSame([], $item['blocks']);
    }

    /**
     * Validation active : le contributeur soumet au lieu de publier, l'administrateur valide la page en attente
     * @return void
     */
    public function testPublicationRights(): void
    {
        $this->setPageValidation(true);
        $contributorHeaders = $this->contributorHeaders($contributor);
        $page = $this->createTitledPage($contributor, 'Soumise');

        $item = $this->getItem($page, $contributorHeaders);
        $this->assertSame(
            [false, true, false],
            [$item['can']['publish'], $item['can']['submit'], $item['can']['validate']],
        );

        $page = $this->reload($page);
        $page
            ->setValidationStatus(PageValidationStatus::PENDING->value)
            ->setValidationUser($this->em->find(User::class, $contributor->getId()))
            ->setValidationAt(new \DateTimeImmutable('2026-12-01 10:00:00'));
        $this->persistAndFlush($page);

        $item = $this->getItem($page, $contributorHeaders);
        $this->assertSame(
            [false, false, false],
            [$item['can']['publish'], $item['can']['submit'], $item['can']['validate']],
        );
        $this->assertSame(
            ['pending', $contributor->getId()],
            [$item['validation']['status'], $item['validation']['user']['id']],
        );
        $this->assertSame('pending', $item['menuLock']);

        $item = $this->getItem($page, $this->adminHeaders());
        $this->assertSame(
            [true, false, true],
            [$item['can']['publish'], $item['can']['submit'], $item['can']['validate']],
        );

        $page = $this->reload($page);
        $page->setValidationStatus(PageValidationStatus::REFUSED->value)->setValidationComment('Trop court');
        $this->persistAndFlush($page);
        $item = $this->getItem($page, $contributorHeaders);
        $this->assertSame(['refused', 'Trop court'], [$item['validation']['status'], $item['validation']['comment']]);
        $this->assertTrue($item['can']['submit']);

        $page = $this->reload($page);
        $page->setStatus(PageStatus::ARCHIVED->value);
        $this->persistAndFlush($page);
        $item = $this->getItem($page, $contributorHeaders);
        $this->assertSame(
            [false, false, false],
            [$item['can']['publish'], $item['can']['submit'], $item['can']['validate']],
        );
    }

    /**
     * La version suit le contenu, pas les lectures ; la page d'un autre se lit sans droit de modification
     * @return void
     */
    public function testVersionAndRights(): void
    {
        $headers = $this->contributorHeaders();
        $page = $this->createTitledPage(null, 'Autre');
        $etag = $this->requestV2('GET', '/admin/pages/' . $page->getId(), headers: $headers)->headers->get('ETag');

        $page = $this->reload($page);
        $this->createPageStatistique($page, ['key' => PageStatistics::NB_READ->value, 'value' => '3']);
        $response = $this->requestV2('GET', '/admin/pages/' . $page->getId(), headers: $headers);
        $this->assertSame($etag, $response->headers->get('ETag'));
        $this->assertFalse($this->decode($response)['permissions']['edit']);
        $this->assertFalse($this->decode($response)['can']['publish']);

        $page = $this->reload($page);
        $page->getPageTranslationByLocale('fr')?->setTitre('Autre titre');
        $this->persistAndFlush($page);
        $response = $this->requestV2('GET', '/admin/pages/' . $page->getId(), headers: $headers);
        $this->assertNotSame($etag, $response->headers->get('ETag'));
    }

    /**
     * 404 pour une page inconnue et quand l'opération est désactivée
     * @return void
     */
    public function testNotFound(): void
    {
        $headers = $this->contributorHeaders($user);
        $page = $this->createTitledPage($user, 'Accueil');
        $this->assertProblem($this->requestV2('GET', '/admin/pages/999999', headers: $headers), 404);

        $this->container->get(ModuleActivationService::class)->setOperationDisabled('admin_page_get', true);
        $this->assertProblem($this->requestV2('GET', '/admin/pages/' . $page->getId(), headers: $headers), 404);
        $this->container->get(ModuleActivationService::class)->setOperationDisabled('admin_page_get', false);

        $this->container->get(ModuleActivationService::class)->setModuleDisabled(CoreModuleId::PAGE->value, true);
        $this->assertProblem($this->requestV2('GET', '/admin/pages/' . $page->getId(), headers: $headers), 404);
    }

    /**
     * Page relue dans le gestionnaire d'entités des tests, détachée par la requête précédente
     * @param Page $page
     * @return Page
     */
    private function reload(Page $page): Page
    {
        return $this->em->find(Page::class, $page->getId()) ?? throw new \LogicException('Page introuvable');
    }

    /**
     * Lecture réussie d'une page
     * @param Page $page
     * @param array<string, string> $headers
     * @return array<string, mixed>
     */
    private function getItem(Page $page, array $headers): array
    {
        $response = $this->requestV2('GET', '/admin/pages/' . $page->getId(), headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        return $this->decode($response);
    }
}
