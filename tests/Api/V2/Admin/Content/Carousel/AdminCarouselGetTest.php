<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de GET /admin/carousels/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Carousel;

use App\Api\V2\Resource\Admin\Content\Carousel\AdminCarousel;

class AdminCarouselGetTest extends AdminCarouselTestCase
{
    /**
     * Images dans l'ordre, média résumé avec son IRI, légende de chaque langue du site
     * @return void
     */
    public function testGet(): void
    {
        $headers = $this->contributorHeaders($user);
        $first = $this->createMedia();
        $second = $this->createMedia(fileName: 'autre.png');
        $carousel = $this->createCarousel($user, 'Accueil', [$second, $first]);
        $this->createCarouselCaption($carousel->getCarouselImages()->first(), 'Une légende');

        $response = $this->requestV2('GET', '/admin/carousels/' . $carousel->getId(), headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminCarousel::class);
        $content = $this->decode($response);

        $this->assertSame(
            ['Accueil', 'full_width', false],
            [$content['title'], $content['format'], $content['disabled']],
        );
        $this->assertSame(['Accueil', 'Accueil en', 'Accueil es'], array_column($content['translations'], 'title'));
        $this->assertSame([$second->getId(), $first->getId()], $this->mediaIds($content));
        $this->assertSame(2, $content['imageCount']);
        $this->assertArrayNotHasKey('previewUrls', $content);

        $image = $content['images'][0];
        $this->assertSame('/api/v2/admin/medias/' . $second->getId(), $image['media']['@id']);
        $this->assertSame($second->getMediaTranslations()->first()->getAlt(), $image['media']['alt']);
        $this->assertNotNull($image['media']['url']);
        $this->assertFalse($image['media']['trashed']);
        $this->assertArrayNotHasKey('usageCount', $image['media']);
        $this->assertSame(['fr' => 'Une légende', 'en' => null, 'es' => null], $this->captions($image));

        $english = $this->requestV2('GET', '/admin/carousels/' . $carousel->getId() . '?locale=en', headers: $headers);
        $this->assertSame('Accueil en', $this->decode($english)['title']);
    }

    /**
     * Image à la corbeille gardée dans la liste, sans adresse ; carrousel inconnu en 404
     * @return void
     */
    public function testTrashedImageAndNotFound(): void
    {
        $headers = $this->contributorHeaders($user);
        $media = $this->createMedia(customData: ['trashedAt' => new \DateTimeImmutable(), 'trashRoot' => true]);
        $carousel = $this->createCarousel($user, 'Accueil', [$media]);

        $content = $this->decode($this->requestV2('GET', '/admin/carousels/' . $carousel->getId(), headers: $headers));
        $this->assertTrue($content['images'][0]['media']['trashed']);
        $this->assertNull($content['images'][0]['media']['url']);
        $this->assertSame([1, 0], [$content['imageCount'], $content['visibleImageCount']]);

        $problem = $this->assertProblem($this->requestV2('GET', '/admin/carousels/999999', headers: $headers), 404);
        $this->assertSame($this->translator->trans('carousel.error.not_found', domain: 'carousel'), $problem['detail']);
    }
}
