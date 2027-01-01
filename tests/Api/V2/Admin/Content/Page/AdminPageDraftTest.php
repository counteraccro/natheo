<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de GET, PUT et DELETE /admin/page_drafts/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Page;

use App\Api\V2\Resource\Admin\Content\Page\AdminPageDraft;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageDraft;
use App\Entity\Admin\System\ActionLog;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Content\Page\PageValidationStatus;

class AdminPageDraftTest extends AdminPageTestCase
{
    /**
     * Création puis remplacement du brouillon, la page en ligne restant inchangée ; un bloc garde son identifiant
     * @return void
     */
    public function testPutAndGet(): void
    {
        $headers = $this->contributorHeaders($user);
        $page = $this->createTitledPage($user, 'En ligne');
        $block = $this->createPageContent($page, ['renderBlock' => 1]);
        $path = '/admin/page_drafts/' . $page->getId();

        $this->assertProblem($this->requestV2('GET', $path, headers: $headers), 404);

        $body = $this->pageBody('Nouvelle version');
        $body['blocks'][0]['id'] = $block->getId();
        $response = $this->requestV2('PUT', $path, body: $body, headers: $headers);
        $this->assertContains($response->getStatusCode(), [200, 201]);
        $created = $response->headers->get('ETag');
        $this->assertMatchesResourceItemJsonSchema(AdminPageDraft::class);
        $item = $this->decode($response);
        $this->assertSame(
            ['Nouvelle version fr', 'nouvelle-version-fr', $block->getId(), $user->getId()],
            [$item['title'], $item['translations'][0]['slug'], $item['blocks'][0]['id'], $item['author']['id']],
        );

        $online = $this->decode($this->requestV2('GET', '/admin/pages/' . $page->getId(), headers: $headers));
        $this->assertSame(['En ligne', true], [$online['title'], $online['hasDraft']]);

        $response = $this->requestV2('GET', $path, headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminPageDraft::class);
        $etag = $response->headers->get('ETag');
        $this->assertNotNull($etag);
        $this->assertSame($etag, $created);

        $body['translations'][0]['title'] = 'Deuxième version';
        $response = $this->requestV2('PUT', $path, body: $body, headers: ['HTTP_IF_MATCH' => $etag, ...$headers]);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSame('Deuxième version', $this->decode($response)['title']);
        $this->assertSame(
            $response->headers->get('ETag'),
            $this->requestV2('GET', $path, headers: $headers)->headers->get('ETag'),
        );
        $this->assertProblem(
            $this->requestV2('PUT', $path, body: $body, headers: ['HTTP_IF_MATCH' => $etag, ...$headers]),
            412,
        );

        $this->assertSame(
            'En ligne',
            $this->reload(Page::class, $page->getId())?->getPageTranslationByLocale('fr')?->getTitre(),
        );
        $id = (string) $page->getId();
        $this->assertSame(
            [
                ['create', 'AdminPageDraft', $id, 'Nouvelle version fr'],
                ['update', 'AdminPageDraft', $id, 'Deuxième version'],
            ],
            $this->logs(),
        );
        $this->assertSame(
            [null, ['translations.fr.title']],
            array_map(
                fn(ActionLog $log) => $log->getChanges(),
                $this->em->getRepository(ActionLog::class)->findBy(['module' => 'page'], ['id' => 'ASC']),
            ),
        );
    }

    /**
     * Contenu complet exigé ; slug pris par une autre page refusé, celui de la page acceptée
     * @return void
     */
    public function testValidation(): void
    {
        $headers = $this->contributorHeaders($user);
        $page = $this->createTitledPage($user, 'En ligne');
        $this->createTitledPage(null, 'Autre');
        $path = '/admin/page_drafts/' . $page->getId();

        $content = $this->assertProblem($this->requestV2('PUT', $path, body: ['tags' => []], headers: $headers), 422);
        $paths = array_column($content['violations'], 'propertyPath');
        sort($paths);
        $this->assertSame(['category', 'render', 'translations'], $paths);

        $body = $this->pageBody('En ligne');
        $body['translations'][0]['slug'] = 'en-ligne';
        $body['translations'][1]['slug'] = 'autre-en';
        $content = $this->assertProblem($this->requestV2('PUT', $path, body: $body, headers: $headers), 422);
        $this->assertSame(['translations[1].slug'], array_column($content['violations'], 'propertyPath'));
    }

    /**
     * Brouillon refusé pour une page non publiée, archivée, d'un autre ou en attente pour un contributeur
     * @return void
     */
    public function testRefused(): void
    {
        $headers = $this->contributorHeaders($user);
        $draftPage = $this->createTitledPage($user, 'Projet', ['status' => PageStatus::DRAFT->value]);
        $archived = $this->createTitledPage($user, 'Ancienne', ['status' => PageStatus::ARCHIVED->value]);
        $other = $this->createTitledPage(null, 'Autre');
        $pending = $this->createTitledPage($user, 'Soumise', [
            'validationStatus' => PageValidationStatus::PENDING->value,
        ]);
        $body = $this->pageBody('Version');

        foreach ([$draftPage, $archived, $pending] as $page) {
            $this->assertProblem(
                $this->requestV2('PUT', '/admin/page_drafts/' . $page->getId(), body: $body, headers: $headers),
                409,
            );
        }
        $this->assertProblem(
            $this->requestV2('PUT', '/admin/page_drafts/' . $other->getId(), body: $body, headers: $headers),
            403,
        );
        $this->assertProblem($this->requestV2('PUT', '/admin/page_drafts/999999', body: $body, headers: $headers), 404);
    }

    /**
     * L'abandon supprime le brouillon et retire la soumission en cours
     * @return void
     */
    public function testDelete(): void
    {
        $headers = $this->adminHeaders();
        $page = $this->createTitledPage(null, 'En ligne', [
            'validationStatus' => PageValidationStatus::PENDING->value,
        ]);
        $this->createPageDraft($page);
        $path = '/admin/page_drafts/' . $page->getId();

        $this->assertEquals(204, $this->requestV2('DELETE', $path, headers: $headers)->getStatusCode());
        $this->assertSame([], $this->em->getRepository(PageDraft::class)->findBy(['page' => $page->getId()]));
        $this->assertSame(
            PageValidationStatus::NONE->value,
            $this->reload(Page::class, $page->getId())?->getValidationStatus(),
        );
        $this->assertSame([['delete', 'AdminPageDraft', (string) $page->getId(), 'Brouillon fr']], $this->logs());
        $this->assertProblem($this->requestV2('DELETE', $path, headers: $headers), 404);
    }
}
