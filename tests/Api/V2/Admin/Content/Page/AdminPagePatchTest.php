<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de PATCH /admin/pages/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Page;

use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageContent;
use App\Entity\Admin\Content\Page\PageDraft;
use App\Enum\Admin\Content\Page\PageContentType;
use App\Enum\Admin\Content\Page\PageRender;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Content\Page\PageValidationStatus;

class AdminPagePatchTest extends AdminPageTestCase
{
    /**
     * Contenu d'une page jamais publiée : blocs modifiés sur place, bloc absent supprimé, slug hors format gardé
     * tel quel, image retirée, tags remplacés
     * @return void
     */
    public function testUpdateContent(): void
    {
        $headers = $this->contributorHeaders($user);
        $page = $this->createTitledPage($user, 'Projet', [
            'status' => PageStatus::DRAFT->value,
            'render' => PageRender::TWO_BLOCK->value,
            'headerImg' => '/assets/medias/entete.webp',
        ]);
        $page->getPageTranslationByLocale('en')?->setUrl('Ancienne_URL');
        $this->persistAndFlush($page);
        $first = $this->createPageContent($page, ['renderBlock' => 1]);
        $second = $this->createPageContent($page, ['renderBlock' => 2]);
        $tag = $this->createTag(null, ['disabled' => false]);
        $this->createPageTag($page, $tag);
        $path = '/admin/pages/' . $page->getId();

        $response = $this->requestV2(
            'PATCH',
            $path,
            body: [
                'translations' => [
                    ['locale' => 'fr', 'title' => 'Projet modifié', 'slug' => 'projet-modifie'],
                    ['locale' => 'en', 'title' => 'Project', 'slug' => 'Ancienne_URL'],
                ],
                'headerImage' => null,
                'blocks' => [
                    [
                        'id' => $first->getId(),
                        'slot' => 2,
                        'type' => 'text',
                        'content' => ['translations' => [['locale' => 'fr', 'text' => 'Nouveau texte']]],
                    ],
                    ['slot' => 1, 'type' => 'listing', 'content' => ['category' => 'blog']],
                ],
                'tags' => [],
            ],
            headers: $headers,
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminPage::class);
        $item = $this->decode($response);
        $this->assertSame(
            ['Projet modifié', 'projet-modifie', 'Ancienne_URL', 'Projet es'],
            [
                $item['title'],
                $item['translations'][0]['slug'],
                $item['translations'][1]['slug'],
                $item['translations'][2]['title'],
            ],
        );
        $this->assertNull($item['headerImage']);
        $this->assertSame([], $item['tags']);
        $this->assertSame([1, 2], array_column($item['blocks'], 'slot'));
        $this->assertSame($first->getId(), $item['blocks'][1]['id']);
        $this->assertNotContains($item['blocks'][0]['id'], [null, $first->getId(), $second->getId()]);
        $this->assertSame('Nouveau texte', $item['blocks'][1]['content']['translations'][0]['text']);
        $this->assertNull($this->reload(PageContent::class, $second->getId()));

        $content = $this->assertProblem(
            $this->requestV2('PATCH', $path, body: ['render' => 'one_block'], headers: $headers),
            422,
        );
        $this->assertSame('render', $content['violations'][0]['propertyPath']);
        $this->assertSame([['update', 'AdminPage', (string) $page->getId(), 'Projet modifié']], $this->logs());
    }

    /**
     * Contenu d'une page publiée refusé ; activation, landing page et refus de retirer ou désactiver la landing page
     * @return void
     */
    public function testPublishedStateAndLanding(): void
    {
        $headers = $this->contributorHeaders($user);
        $page = $this->createTitledPage($user, 'En ligne');
        $landing = $this->createTitledPage(null, 'Accueil', ['landingPage' => true]);
        $draft = $this->createTitledPage($user, 'Brouillon', ['status' => PageStatus::DRAFT->value]);
        $path = '/admin/pages/' . $page->getId();
        $id = (string) $page->getId();

        $this->assertProblem($this->requestV2('PATCH', $path, body: ['category' => 'blog'], headers: $headers), 409);
        $this->assertTrue(
            $this->decode($this->requestV2('PATCH', $path, body: ['disabled' => true], headers: $headers))['disabled'],
        );
        $this->assertProblem($this->requestV2('PATCH', $path, body: ['landingPage' => true], headers: $headers), 409);
        $this->assertProblem($this->requestV2('PATCH', $path, body: ['category' => 'blog'], headers: $headers), 409);
        $this->requestV2('PATCH', $path, body: ['disabled' => false], headers: $headers);

        $item = $this->decode($this->requestV2('PATCH', $path, body: ['landingPage' => true], headers: $headers));
        $this->assertTrue($item['landingPage']);
        $this->assertFalse($this->reload(Page::class, $landing->getId())?->isLandingPage());

        $content = $this->assertProblem(
            $this->requestV2('PATCH', $path, body: ['landingPage' => false], headers: $headers),
            422,
        );
        $this->assertSame('landingPage', $content['violations'][0]['propertyPath']);
        $this->assertProblem($this->requestV2('PATCH', $path, body: ['disabled' => true], headers: $headers), 409);
        $this->assertProblem($this->requestV2('PATCH', $path, body: ['status' => 'archived'], headers: $headers), 409);
        $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/pages/' . $draft->getId(),
                body: ['landingPage' => true],
                headers: $headers,
            ),
            409,
        );

        $this->assertSame(
            [
                ['disable', 'AdminPage', $id, 'En ligne'],
                ['enable', 'AdminPage', $id, 'En ligne'],
                ['update', 'AdminPage', (string) $landing->getId(), 'Accueil'],
                ['update', 'AdminPage', $id, 'En ligne'],
            ],
            $this->logs(),
        );
    }

    /**
     * L'archivage supprime le brouillon et la soumission ; une page archivée refuse toute modification
     * @return void
     */
    public function testArchive(): void
    {
        $this->setPageValidation(true);
        $headers = $this->adminHeaders();
        $page = $this->createTitledPage(null, 'Ancienne', [
            'validationStatus' => PageValidationStatus::PENDING->value,
        ]);
        $this->createPageDraft($this->reload(Page::class, $page->getId()));
        $path = '/admin/pages/' . $page->getId();

        $content = $this->assertProblem(
            $this->requestV2('PATCH', $path, body: ['status' => 'publish'], headers: $headers),
            422,
        );
        $this->assertSame('status', $content['violations'][0]['propertyPath']);

        $item = $this->decode($this->requestV2('PATCH', $path, body: ['status' => 'archived'], headers: $headers));
        $this->assertSame(['archived', 'none', false], [$item['status'], $item['validationStatus'], $item['hasDraft']]);
        $this->assertSame([], $this->em->getRepository(PageDraft::class)->findBy(['page' => $page->getId()]));
        $this->assertSame([['archive', 'AdminPage', (string) $page->getId(), 'Ancienne']], $this->logs());

        $this->assertProblem($this->requestV2('PATCH', $path, body: ['disabled' => true], headers: $headers), 409);
    }

    /**
     * Page d'un autre refusée au contributeur ; page en attente verrouillée pour lui seul ; If-Match périmé
     * @return void
     */
    public function testRightsAndConcurrency(): void
    {
        $headers = $this->contributorHeaders($user);
        $other = $this->createTitledPage(null, 'Autre', ['status' => PageStatus::DRAFT->value]);
        $pending = $this->createTitledPage($user, 'Soumise', [
            'status' => PageStatus::DRAFT->value,
            'validationStatus' => PageValidationStatus::PENDING->value,
        ]);
        $adminHeaders = $this->adminHeaders();
        $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/pages/' . $other->getId(),
                body: ['category' => 'blog'],
                headers: $headers,
            ),
            403,
        );

        $path = '/admin/pages/' . $pending->getId();
        $this->assertProblem($this->requestV2('PATCH', $path, body: ['category' => 'blog'], headers: $headers), 409);
        $this->assertProblem($this->requestV2('PATCH', $path, body: ['disabled' => true], headers: $headers), 409);
        $this->assertEquals(
            200,
            $this->requestV2('PATCH', $path, body: ['category' => 'blog'], headers: $adminHeaders)->getStatusCode(),
        );

        $etag = $this->requestV2('GET', $path, headers: $adminHeaders)->headers->get('ETag');
        $this->createPageContent($this->reload(Page::class, $pending->getId()), [
            'renderBlock' => 1,
            'type' => PageContentType::LISTING->value,
            'typeId' => 1,
        ]);
        $this->assertProblem(
            $this->requestV2(
                'PATCH',
                $path,
                body: ['category' => 'faq'],
                headers: ['HTTP_IF_MATCH' => $etag, ...$adminHeaders],
            ),
            412,
        );
        $this->assertProblem(
            $this->requestV2('PATCH', '/admin/pages/999999', body: ['disabled' => true], headers: $adminHeaders),
            404,
        );
    }
}
