<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de GET /page_contents/{id} pour un bloc carrousel
 */

namespace App\Tests\Api\V2\Content\Page;

use App\Api\V2\Resource\Content\Page\PageContent as PageContentResource;
use App\Entity\Admin\Content\Carousel\Carousel;
use App\Entity\Admin\Content\Media\Media;
use App\Entity\Admin\Content\Media\MediaTranslation;
use App\Entity\Admin\Content\Page\PageContent;
use App\Enum\Admin\Content\Carousel\CarouselFormat;
use App\Enum\Admin\Content\Page\PageContentType;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Tests\Api\V2\AppApiV2TestCase;

class PageContentCarouselTest extends AppApiV2TestCase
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
     * Images dans l'ordre, textes de la langue demandée, texte alternatif repris de la langue par défaut
     * @return void
     */
    public function testRead(): void
    {
        $first = $this->createMedia();
        $first->setHasMedium(true)->setHasThumbnail(true)->setWidth(4000)->setHeight(2500);
        $this->setAlt($first, ['fr' => 'Tableau de bord', 'en' => 'Dashboard', 'es' => '']);
        $second = $this->createMedia();
        $second->setHasMedium(false)->setHasThumbnail(false);
        $this->setAlt($second, []);
        $carousel = $this->createCarousel(null, 'Vues', [$first, $second], ['format' => CarouselFormat::MULTIPLE]);
        $image = $carousel->getCarouselImages()->first();
        $this->createCarouselCaption($image, 'Accueil', 'fr');
        $this->createCarouselCaption($image, 'Home', 'en');
        $block = $this->createBlock($carousel);

        $content = $this->read($block, 'fr');
        $this->assertSame(['Vues', 'multiple'], [$content['title'], $content['format']]);
        $this->assertCount(2, $content['images']);
        $image = $content['images'][0];
        $this->assertSame(
            [4000, 2500, 'Tableau de bord', 'Accueil'],
            [$image['width'], $image['height'], $image['alt'], $image['caption']],
        );
        $this->assertStringContainsString((string) $first->getPath(), $image['url']);
        $this->assertStringContainsString('/medium/', $image['mediumUrl']);
        $this->assertStringContainsString('/thumbnails', $image['thumbnailUrl']);
        $image = $content['images'][1];
        $this->assertSame(
            [null, null, '', null],
            [$image['mediumUrl'], $image['thumbnailUrl'], $image['alt'], $image['caption']],
        );

        $content = $this->read($block, 'en');
        $this->assertSame(
            ['Vues en', 'Dashboard', 'Home'],
            [$content['title'], $content['images'][0]['alt'], $content['images'][0]['caption']],
        );
        $image = $this->read($block, 'es')['images'][0];
        $this->assertSame(['Tableau de bord', null], [$image['alt'], $image['caption']]);
    }

    /**
     * Image à la corbeille retirée ; carrousel désactivé, supprimé ou sans image visible absent de la page et 404
     * @return void
     */
    public function testUnavailable(): void
    {
        $trashed = $this->createMedia();
        $trashed->setTrashedAt(new \DateTimeImmutable());
        $visible = $this->createMedia();
        $this->em->flush();

        $partial = $this->createBlock($this->createCarousel(null, 'Partiel', [$trashed, $visible]));
        $empty = [
            $this->createBlock($this->createCarousel(null, 'Désactivé', [$visible], ['disabled' => true])),
            $this->createBlock($this->createCarousel(null, 'Vide')),
            $this->createBlock($this->createCarousel(null, 'Jeté', [$trashed])),
            $this->createBlock(null),
        ];

        $this->assertCount(1, $this->read($partial, 'fr')['images']);
        $this->assertSame([$partial->getId()], $this->pageBlocks($partial));
        foreach ($empty as $block) {
            $this->assertSame([], $this->pageBlocks($block));
            $this->assertProblem($this->requestV2('GET', '/page_contents/' . $block->getId() . '?locale=fr'), 404);
        }
    }

    /**
     * Autant de requêtes pour une image que pour cinquante
     * @return void
     */
    public function testQueryCount(): void
    {
        $counts = [];
        foreach ([1, 50] as $size) {
            $medias = array_map(fn() => $this->createMedia(), range(1, $size));
            $block = $this->createBlock($this->createCarousel(null, 'Vues', $medias));
            $this->em->clear();
            $this->client->enableProfiler();
            $this->assertCount($size, $this->read($block, 'fr')['images']);
            $counts[] = $this->client->getProfile()->getCollector('db')->getQueryCount();
        }
        $this->assertSame($counts[0], $counts[1]);
    }

    /**
     * Contenu d'un bloc, réponse vérifiée par son schéma
     * @param PageContent $block
     * @param string $locale
     * @return array<string, mixed>
     */
    private function read(PageContent $block, string $locale): array
    {
        $response = $this->requestV2('GET', '/page_contents/' . $block->getId() . '?locale=' . $locale);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(PageContentResource::class);
        $content = $this->decode($response);
        $this->assertSame('carousel', $content['type']);
        return $content['content'];
    }

    /**
     * Identifiants des blocs annoncés par la page d'un bloc
     * @param PageContent $block
     * @return int[]
     */
    private function pageBlocks(PageContent $block): array
    {
        $response = $this->requestV2('GET', '/pages/' . $block->getPage()?->getId() . '?locale=fr');
        $this->assertEquals(200, $response->getStatusCode());
        return array_column($this->decode($response)['contents'], 'id');
    }

    /**
     * Bloc carrousel d'une nouvelle page publiée
     * @param Carousel|null $carousel null pour un carrousel supprimé
     * @return PageContent
     */
    private function createBlock(?Carousel $carousel): PageContent
    {
        $page = $this->createPage(customData: ['status' => PageStatus::PUBLISH->value, 'disabled' => false]);
        foreach ($this->locales as $locale) {
            $this->createPageTranslation($page, ['locale' => $locale]);
        }
        return $this->createPageContent($page, [
            'type' => PageContentType::CAROUSEL->value,
            'typeId' => $carousel?->getId() ?? 999999,
        ]);
    }

    /**
     * Texte alternatif d'un média par langue, à la place de ses traductions
     * @param Media $media
     * @param array<string, string> $texts
     * @return void
     */
    private function setAlt(Media $media, array $texts): void
    {
        foreach ($media->getMediaTranslations()->toArray() as $translation) {
            $media->removeMediaTranslation($translation);
        }
        $this->em->flush();
        foreach ($texts as $locale => $alt) {
            $media->addMediaTranslation((new MediaTranslation())->setLocale($locale)->setTitle('Image')->setAlt($alt));
        }
        $this->persistAndFlush($media);
    }
}
