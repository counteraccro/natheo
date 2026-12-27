<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests du bloc carrousel d'une page, de son brouillon et de ses révisions
 */

namespace App\Tests\Api\V2\Admin\Content\Page;

use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Entity\Admin\Content\Carousel\Carousel;
use App\Entity\Admin\Content\Page\PageContent;
use App\Enum\Admin\Content\Carousel\CarouselFormat;
use App\Enum\Admin\Content\Page\PageContentType;

class AdminPageCarouselBlockTest extends AdminPageTestCase
{
    /**
     * @return void
     */
    protected function tearDown(): void
    {
        $this->clearMediaStorage();
        parent::tearDown();
    }

    /**
     * Bloc enregistré avec le résumé de son carrousel et ses images hors corbeille, un carrousel désactivé restant accepté
     * @return void
     */
    public function testCreate(): void
    {
        $headers = $this->contributorHeaders();
        $carousel = $this->createCarousel(
            null,
            'Vues',
            [$this->createMedia(), $this->createMedia(null, null, ['trashedAt' => new \DateTimeImmutable()])],
            ['format' => CarouselFormat::THUMBNAILS, 'disabled' => true],
        );

        $response = $this->requestV2(
            'POST',
            '/admin/pages',
            body: $this->pageBody('Accueil', ['blocks' => [$this->block($carousel->getId())]]),
            headers: $headers,
        );
        $this->assertEquals(201, $response->getStatusCode(), (string) $response->getContent());
        $this->assertMatchesResourceItemJsonSchema(AdminPage::class);
        $block = $this->decode($response)['blocks'][0];
        $this->assertSame('carousel', $block['type']);
        $this->assertSame(
            [
                'id' => $carousel->getId(),
                'title' => 'Vues',
                'disabled' => true,
                'format' => 'thumbnails',
                'imageCount' => 2,
                'visibleImageCount' => 1,
            ],
            array_diff_key($block['content']['carousel'], ['@type' => 0]),
        );

        $content = $this->reload(PageContent::class, $block['id']);
        $this->assertSame(
            [PageContentType::CAROUSEL->value, $carousel->getId()],
            [$content?->getType(), $content?->getTypeId()],
        );
    }

    /**
     * Carrousel absent ou inconnu
     * @return void
     */
    public function testValidation(): void
    {
        $headers = $this->contributorHeaders();
        $body = $this->pageBody('Accueil', ['blocks' => [['slot' => 1, 'type' => 'carousel', 'content' => []]]]);
        $content = $this->assertProblem($this->requestV2('POST', '/admin/pages', body: $body, headers: $headers), 422);
        $this->assertSame(['blocks[0].content.carousel'], array_column($content['violations'], 'propertyPath'));

        $body['blocks'] = [$this->block(999999)];
        $this->assertProblem($this->requestV2('POST', '/admin/pages', body: $body, headers: $headers), 404);
        $this->assertSame([], $this->logs());
    }

    /**
     * Brouillon relu avec son carrousel ; révision dont le carrousel a été supprimé lue sans lui
     * @return void
     */
    public function testDraftAndRevision(): void
    {
        $headers = $this->contributorHeaders($user);
        $page = $this->createTitledPage($user, 'En ligne');
        $carousel = $this->createCarousel($user, 'Vues');
        $body = $this->pageBody('Version', ['blocks' => [$this->block($carousel->getId())]]);

        $path = '/admin/page_drafts/' . $page->getId();
        $response = $this->requestV2('PUT', $path, body: $body, headers: $headers);
        $this->assertContains($response->getStatusCode(), [200, 201]);
        $block = $this->decode($this->requestV2('GET', $path, headers: $headers))['blocks'][0];
        $this->assertSame('Vues', $block['content']['carousel']['title']);

        $revision = $this->decode(
            $this->requestV2(
                'POST',
                '/admin/page_revisions',
                body: ['page' => '/api/v2/admin/pages/' . $page->getId(), 'content' => $body],
                headers: $headers,
            ),
        );
        $this->em->remove($this->reload(Carousel::class, $carousel->getId()));
        $this->em->flush();
        $response = $this->requestV2('GET', '/admin/page_revisions/' . $revision['id'], headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $block = $this->decode($response)['blocks'][0];
        $this->assertSame('carousel', $block['type']);
        $this->assertNull($block['content']['carousel']);
    }

    /**
     * Bloc carrousel d'un corps de requête
     * @param int|null $id carrousel affiché
     * @return array<string, mixed>
     */
    private function block(?int $id): array
    {
        return ['slot' => 1, 'type' => 'carousel', 'content' => ['carousel' => '/api/v2/admin/carousels/' . $id]];
    }
}
