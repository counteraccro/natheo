<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de PATCH /admin/carousels/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Carousel;

use App\Api\V2\Resource\Admin\Content\Carousel\AdminCarousel;

class AdminCarouselPatchTest extends AdminCarouselTestCase
{
    /**
     * Champs absents inchangés, statut tracé disable / enable
     * @return void
     */
    public function testPartial(): void
    {
        $headers = $this->contributorHeaders($user);
        $media = $this->createMedia();
        $carousel = $this->createCarousel($user, 'Accueil', [$media]);
        $path = '/admin/carousels/' . $carousel->getId();

        $response = $this->requestV2(
            'PATCH',
            $path,
            body: ['format' => 'multiple', 'translations' => [['locale' => 'en', 'title' => 'Home']]],
            headers: $headers,
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminCarousel::class);
        $content = $this->decode($response);
        $this->assertSame(['Accueil', 'Home', 'Accueil es'], array_column($content['translations'], 'title'));
        $this->assertSame('multiple', $content['format']);
        $this->assertSame([$media->getId()], $this->mediaIds($content));

        foreach ([true, false] as $disabled) {
            $response = $this->requestV2('PATCH', $path, body: ['disabled' => $disabled], headers: $headers);
            $this->assertSame($disabled, $this->decode($response)['disabled']);
        }
        $this->assertSame(['update', 'disable', 'enable'], array_column($this->logs(), 0));
    }

    /**
     * La liste reçue remplace la précédente : ordre, ajout, retrait et légendes
     * @return void
     */
    public function testImages(): void
    {
        $headers = $this->contributorHeaders($user);
        [$a, $b, $c] = array_map(fn(int $i) => $this->createMedia(fileName: $i . '.png'), range(1, 3));
        $carousel = $this->createCarousel($user, 'Accueil', [$a, $b]);
        $this->createCarouselCaption($carousel->getCarouselImages()->first(), 'Première');
        $path = '/admin/carousels/' . $carousel->getId();

        $content = $this->patchImages($path, [$this->image($b, ['es' => 'Dos']), $this->image($a)], $headers);
        $this->assertSame([$b->getId(), $a->getId()], $this->mediaIds($content));
        $this->assertSame(['fr' => null, 'en' => null, 'es' => 'Dos'], $this->captions($content['images'][0]));
        $this->assertSame(['fr' => null, 'en' => null, 'es' => null], $this->captions($content['images'][1]));

        $content = $this->patchImages($path, [$this->image($c), $this->image($b)], $headers);
        $this->assertSame([$c->getId(), $b->getId()], $this->mediaIds($content));
        $this->em->clear();
        $read = $this->decode($this->requestV2('GET', $path, headers: $headers));
        $this->assertSame($content['images'], $read['images']);

        $this->assertSame([], $this->patchImages($path, [], $headers)['images']);
    }

    /**
     * Une image mise à la corbeille reste acceptée dans son carrousel, refusée dans un autre
     * @return void
     */
    public function testTrashedImage(): void
    {
        $headers = $this->contributorHeaders($user);
        $trashed = $this->createMedia(customData: ['trashedAt' => new \DateTimeImmutable(), 'trashRoot' => true]);
        $carousel = $this->createCarousel($user, 'Accueil', [$trashed]);
        $other = $this->createCarousel($user, 'Autre');

        $content = $this->patchImages(
            '/admin/carousels/' . $carousel->getId(),
            [$this->image($trashed, ['fr' => 'Vue'])],
            $headers,
        );
        $this->assertSame('Vue', $this->captions($content['images'][0])['fr']);
        $problem = $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/carousels/' . $other->getId(),
                body: ['images' => [$this->image($trashed)]],
                headers: $headers,
            ),
            422,
        );
        $this->assertSame('images[0].media', $problem['violations'][0]['propertyPath']);
    }

    /**
     * Carrousel d'un autre refusé au contributeur, ouvert à l'administrateur
     * @return void
     */
    public function testRights(): void
    {
        $path = '/admin/carousels/' . $this->createCarousel()->getId();
        $headers = $this->contributorHeaders();

        foreach ([['format' => 'multiple'], ['disabled' => true], ['images' => []], []] as $body) {
            $this->assertProblem($this->requestV2('PATCH', $path, body: $body, headers: $headers), 403);
        }
        $this->assertProblem($this->requestV2('PATCH', '/admin/carousels/999999', body: [], headers: $headers), 404);
        $response = $this->requestV2('PATCH', $path, body: ['disabled' => true], headers: $this->adminHeaders());
        $this->assertEquals(200, $response->getStatusCode());
    }

    /**
     * Un changement d'ordre ou de légende périme la version lue
     * @return void
     */
    public function testConcurrency(): void
    {
        $headers = $this->contributorHeaders($user);
        $a = $this->createMedia();
        $b = $this->createMedia(fileName: 'autre.png');
        $path = '/admin/carousels/' . $this->createCarousel($user, 'Accueil', [$a, $b])->getId();
        $etag = $this->requestV2('GET', $path, headers: $headers)->headers->get('ETag');

        $this->patchImages($path, [$this->image($b), $this->image($a)], ['HTTP_IF_MATCH' => $etag, ...$headers]);
        $this->assertProblem(
            $this->requestV2(
                'PATCH',
                $path,
                body: ['format' => 'multiple'],
                headers: ['HTTP_IF_MATCH' => $etag, ...$headers],
            ),
            412,
        );
        $etag = $this->requestV2('GET', $path, headers: $headers)->headers->get('ETag');
        $this->patchImages($path, [$this->image($b, ['fr' => 'Vue']), $this->image($a)], $headers);
        $this->assertNotSame($etag, $this->requestV2('GET', $path, headers: $headers)->headers->get('ETag'));
    }

    /**
     * @param string $path
     * @param array $images
     * @param array $headers
     * @return array
     */
    private function patchImages(string $path, array $images, array $headers): array
    {
        $response = $this->requestV2('PATCH', $path, body: ['images' => $images], headers: $headers);
        $this->assertEquals(200, $response->getStatusCode(), (string) $response->getContent());
        return $this->decode($response);
    }
}
