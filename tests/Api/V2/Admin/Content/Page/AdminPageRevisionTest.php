<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de GET et POST /admin/page_revisions
 */

namespace App\Tests\Api\V2\Admin\Content\Page;

use App\Api\V2\Resource\Admin\Content\Page\AdminPageRevision;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageRevision;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Content\Page\PageValidationStatus;
use App\Service\Api\Admin\Content\Page\ApiAdminPageRevisionService;

class AdminPageRevisionTest extends AdminPageTestCase
{
    /**
     * Révision d'une page, contenu incomplet accepté, lecture de la liste et du contenu, hors du journal
     * @return void
     */
    public function testCreateAndRead(): void
    {
        $headers = $this->contributorHeaders($user);
        $page = $this->createTitledPage($user, 'En ligne');
        $iri = '/api/v2/admin/pages/' . $page->getId();

        $content = $this->pageBody('Version');
        $content['translations'][1]['title'] = '';
        $response = $this->requestV2(
            'POST',
            '/admin/page_revisions',
            body: ['page' => $iri, 'content' => $content],
            headers: $headers,
        );
        $this->assertEquals(201, $response->getStatusCode());
        $first = $this->decode($response);
        $this->assertSame([$iri, $user->getId()], [$first['page'], $first['author']['id']]);
        $this->requestV2(
            'POST',
            '/admin/page_revisions',
            body: ['page' => $iri, 'content' => $this->pageBody('Suite')],
            headers: $headers,
        );

        $response = $this->requestV2('GET', '/admin/page_revisions?page=' . $page->getId(), headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminPageRevision::class);
        $members = $this->decode($response)['member'];
        $this->assertCount(2, $members);
        $this->assertSame($first['id'], $members[1]['id']);
        $this->assertArrayNotHasKey('translations', $members[0]);

        $response = $this->requestV2('GET', '/admin/page_revisions/' . $first['id'], headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminPageRevision::class);
        $item = $this->decode($response);
        $this->assertSame(['Version fr', ''], [$item['translations'][0]['title'], $item['translations'][1]['title']]);
        $this->assertSame('# Version', $item['blocks'][0]['content']['translations'][0]['text']);
        $this->assertSame(
            'En ligne',
            $this->reload(Page::class, $page->getId())?->getPageTranslationByLocale('fr')?->getTitre(),
        );
        $this->assertSame([], $this->logs());
    }

    /**
     * Révisions d'une page pas encore créée : propres à l'utilisateur, rattachées à la page à sa création
     * @return void
     */
    public function testNewPage(): void
    {
        $headers = $this->contributorHeaders($user);
        $otherHeaders = $this->contributorHeaders();

        $created = $this->decode(
            $this->requestV2(
                'POST',
                '/admin/page_revisions',
                body: ['content' => $this->pageBody('Brouillon')],
                headers: $headers,
            ),
        );
        $this->assertNull($created['page']);
        $this->assertCount(
            1,
            $this->decode($this->requestV2('GET', '/admin/page_revisions', headers: $headers))['member'],
        );
        $this->assertSame(
            [],
            $this->decode($this->requestV2('GET', '/admin/page_revisions', headers: $otherHeaders))['member'],
        );
        $this->assertProblem(
            $this->requestV2('GET', '/admin/page_revisions/' . $created['id'], headers: $otherHeaders),
            404,
        );
        $item = $this->decode($this->requestV2('GET', '/admin/page_revisions/' . $created['id'], headers: $headers));
        $this->assertSame('Brouillon fr', $item['translations'][0]['title']);

        $page = $this->decode(
            $this->requestV2('POST', '/admin/pages', body: $this->pageBody('Créée'), headers: $headers),
        );
        $this->assertSame(
            [],
            $this->decode($this->requestV2('GET', '/admin/page_revisions', headers: $headers))['member'],
        );
        $this->assertSame(
            [$created['id']],
            array_column(
                $this->decode($this->requestV2('GET', '/admin/page_revisions?page=' . $page['id'], headers: $headers))[
                    'member'
                ],
                'id',
            ),
        );
    }

    /**
     * Seules les 50 révisions les plus récentes sont gardées ; elles partent avec la page
     * @return void
     */
    public function testPruneAndCascade(): void
    {
        $headers = $this->contributorHeaders($user);
        $page = $this->createTitledPage($user, 'En ligne');
        $oldest = null;
        for ($i = 0; $i < ApiAdminPageRevisionService::MAX_REVISIONS; $i++) {
            $revision = (new PageRevision())
                ->setPage($page)
                ->setUser($user)
                ->setData([])
                ->setCreatedAt(new \DateTimeImmutable('-' . (60 - $i) . ' minutes'));
            $this->em->persist($revision);
            $oldest ??= $revision;
        }
        $this->em->flush();

        $this->requestV2(
            'POST',
            '/admin/page_revisions',
            body: ['page' => '/api/v2/admin/pages/' . $page->getId(), 'content' => $this->pageBody('Nouvelle')],
            headers: $headers,
        );
        $this->assertSame(50, $this->em->getRepository(PageRevision::class)->count(['page' => $page->getId()]));
        $this->assertNull($this->reload(PageRevision::class, $oldest?->getId()));

        $this->requestV2('DELETE', '/admin/pages/' . $page->getId(), headers: $headers);
        $this->assertSame(0, $this->em->getRepository(PageRevision::class)->count(['page' => $page->getId()]));
        $this->assertNotNull($this->reload(User::class, $user->getId()));
    }

    /**
     * Refus : page archivée ou en attente pour un contributeur (409), page d'un autre (403), contenu mal formé (422)
     * @return void
     */
    public function testRefused(): void
    {
        $headers = $this->contributorHeaders($user);
        $archived = $this->createTitledPage($user, 'Ancienne', ['status' => PageStatus::ARCHIVED->value]);
        $pending = $this->createTitledPage($user, 'Soumise', [
            'validationStatus' => PageValidationStatus::PENDING->value,
        ]);
        $other = $this->createTitledPage(null, 'Autre');
        $body = fn(Page $page, array $content = []) => [
            'page' => '/api/v2/admin/pages/' . $page->getId(),
            'content' => $content ?: $this->pageBody('Version'),
        ];

        $this->assertProblem(
            $this->requestV2('POST', '/admin/page_revisions', body: $body($archived), headers: $headers),
            409,
        );
        $this->assertProblem(
            $this->requestV2('POST', '/admin/page_revisions', body: $body($pending), headers: $headers),
            409,
        );
        $this->assertProblem(
            $this->requestV2('POST', '/admin/page_revisions', body: $body($other), headers: $headers),
            403,
        );
        $content = $this->assertProblem(
            $this->requestV2(
                'POST',
                '/admin/page_revisions',
                body: $body($other, ['render' => 'inconnu']),
                headers: $headers,
            ),
            422,
        );
        $this->assertSame('content.render', $content['violations'][0]['propertyPath']);
        $this->assertProblem($this->requestV2('GET', '/admin/page_revisions?page=999999', headers: $headers), 404);
    }
}
