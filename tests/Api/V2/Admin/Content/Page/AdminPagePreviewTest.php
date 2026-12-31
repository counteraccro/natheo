<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de GET /admin/page_previews/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Page;

use App\Api\V2\Resource\Admin\Content\Page\AdminPagePreview;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageContent;
use App\Entity\Admin\Content\Page\PageDraft;

class AdminPagePreviewTest extends AdminPageTestCase
{
    /**
     * Page enregistrée, puis son brouillon, puis une sauvegarde automatique ; rien n'est enregistré
     * @return void
     */
    public function testRead(): void
    {
        $user = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $page = $this->createTitledPage($user, 'En ligne');
        $id = $page->getId();
        $path = '/admin/page_previews/' . $id;
        $menu = $this->createMenu($user, ['disabled' => false]);
        $page->addMenu($menu);
        $this->persistAndFlush($page);

        foreach ([$this->adminSessionHeaders($user), $this->sessionHeaders($user)] as $headers) {
            $response = $this->requestV2('GET', $path, headers: $headers);
            $this->assertEquals(200, $response->getStatusCode());
            $this->assertMatchesResourceItemJsonSchema(AdminPagePreview::class);
            $item = $this->decode($response);
            $this->assertSame([$id, 'En ligne', $id], [$item['id'], $item['page']['title'], $item['page']['id']]);
        }

        $body = $this->pageBody('Brouillon', ['menus' => ['/api/v2/admin/menus/' . $menu->getId()]]);
        $this->requestV2('PUT', '/admin/page_drafts/' . $id, body: $body, headers: $headers);
        $item = $this->decode($this->requestV2('GET', $path, headers: $headers));
        $this->assertSame('Brouillon fr', $item['page']['title']);
        $this->assertSame(['text', 1], [$item['contents'][0]['type'], $item['contents'][0]['position']]);
        $this->assertStringContainsString('Brouillon</h1>', $item['contents'][0]['content']['html']);
        $this->assertSame([$menu->getId()], array_column($item['page']['menus'], 'id'));

        $revision = $this->createRevision($id, $this->pageBody('Saisie'), $headers);
        $item = $this->decode($this->requestV2('GET', $path . '?revision=' . $revision, headers: $headers));
        $this->assertSame('Saisie fr', $item['page']['title']);
        $item = $this->decode($this->requestV2('GET', $path . '?locale=en&revision=' . $revision, headers: $headers));
        $this->assertSame('Saisie en', $item['page']['title']);

        $this->assertSame('En ligne', $this->reload(Page::class, $id)?->getPageTranslationByLocale('fr')?->getTitre());
        $this->assertSame(1, $this->em->getRepository(Page::class)->count([]));
        $this->assertSame(0, $this->em->getRepository(PageContent::class)->count([]));
        $this->assertSame(1, $this->em->getRepository(PageDraft::class)->count([]));
    }

    /**
     * Sauvegardes incomplètes : contenu vide, titre vide, texte vide gardé, blocs sans contenu choisi absents
     * @return void
     */
    public function testIncompleteRevision(): void
    {
        $headers = $this->contributorHeaders($user);
        $page = $this->createTitledPage($user, 'En ligne');
        $path = '/admin/page_previews/' . $page->getId() . '?revision=';
        $contents = [
            [],
            ['blocks' => []],
            $this->pageBody('Vide', [
                'render' => 'three_block',
                'translations' => [['locale' => 'fr', 'title' => '', 'slug' => '']],
                'blocks' => [
                    ['slot' => 1, 'type' => 'text', 'content' => ['translations' => []]],
                    ['slot' => 2, 'type' => 'faq', 'content' => ['faq' => null]],
                    ['slot' => 3, 'type' => 'carousel', 'content' => ['carousel' => null]],
                ],
            ]),
        ];
        foreach ($contents as $content) {
            $revision = $this->createRevision($page->getId(), $content, $headers);
            $response = $this->requestV2('GET', $path . $revision, headers: $headers);
            $this->assertEquals(200, $response->getStatusCode());
            $this->assertMatchesResourceItemJsonSchema(AdminPagePreview::class);
            $this->assertSame(
                isset($content['render']) ? [['text', 1, '']] : [],
                array_map(
                    fn(array $block) => [$block['type'], $block['position'], $block['content']['html']],
                    $this->decode($response)['contents'],
                ),
            );
        }
    }

    /**
     * Page d'un autre, page ou sauvegarde inconnue, sauvegarde d'une autre page
     * @return void
     */
    public function testRefused(): void
    {
        $headers = $this->contributorHeaders($user);
        $page = $this->createTitledPage($user, 'En ligne');
        $second = $this->createTitledPage($user, 'Seconde');
        $other = $this->createTitledPage(null, 'Autre');
        $path = '/admin/page_previews/';
        $revision = $this->createRevision($second->getId(), $this->pageBody('Saisie'), $headers);

        $this->assertProblem($this->requestV2('GET', $path . $other->getId(), headers: $headers), 403);
        $this->assertProblem($this->requestV2('GET', $path . '999999', headers: $headers), 404);
        foreach ([$revision, 999999] as $id) {
            $this->assertProblem(
                $this->requestV2('GET', $path . $page->getId() . '?revision=' . $id, headers: $headers),
                404,
            );
        }
    }

    /**
     * @param int|null $pageId
     * @param array<string, mixed> $content
     * @param array<string, string> $headers
     * @return int identifiant de la sauvegarde
     */
    private function createRevision(?int $pageId, array $content, array $headers): int
    {
        $response = $this->requestV2(
            'POST',
            '/admin/page_revisions',
            body: ['page' => '/api/v2/admin/pages/' . $pageId, 'content' => (object) $content],
            headers: $headers,
        );
        $this->assertEquals(201, $response->getStatusCode());
        return $this->decode($response)['id'];
    }
}
