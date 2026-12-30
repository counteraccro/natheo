<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de DELETE /admin/carousels/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Carousel;

use App\Entity\Admin\Content\Carousel\Carousel;
use App\Entity\Admin\Content\Carousel\CarouselImageTranslation;
use App\Entity\Admin\Content\Media\Media;

class AdminCarouselDeleteTest extends AdminCarouselTestCase
{
    /**
     * Images et légendes supprimées avec le carrousel, médias gardés
     * @return void
     */
    public function testDelete(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $media = $this->createMedia();
        $carousel = $this->createCarousel($user, 'Accueil', [$media]);
        $this->createCarouselCaption($carousel->getCarouselImages()->first(), 'Vue');
        $id = $carousel->getId();
        $mediaId = $media->getId();

        $response = $this->requestV2('DELETE', '/admin/carousels/' . $id, headers: $headers);
        $this->assertEquals(204, $response->getStatusCode());
        $this->em->clear();
        $this->assertNull($this->em->find(Carousel::class, $id));
        $this->assertSame(0, $this->em->getRepository(CarouselImageTranslation::class)->count([]));
        $this->assertNotNull($this->em->find(Media::class, $mediaId));
        $this->assertSame([['delete', 'AdminCarousel', (string) $id, 'Accueil']], $this->logs());
    }

    /**
     * Carrousel d'un autre, If-Match périmé, suppression désactivée par l'option système
     * @return void
     */
    public function testRefused(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $mine = '/admin/carousels/' . $this->createCarousel($user)->getId();
        $other = '/admin/carousels/' . $this->createCarousel()->getId();

        $content = $this->assertProblem($this->requestV2('DELETE', $other, headers: $headers), 403);
        $this->assertSame($this->translator->trans('carousel.error.forbidden', domain: 'carousel'), $content['detail']);
        $this->assertProblem(
            $this->requestV2('DELETE', $mine, headers: ['HTTP_IF_MATCH' => '"perime"', ...$headers]),
            412,
        );
        $this->setAllowDelete(false);
        $this->assertProblem($this->requestV2('DELETE', $mine, headers: $this->adminHeaders()), 403);
        $this->assertSame([], $this->logs());
    }
}
