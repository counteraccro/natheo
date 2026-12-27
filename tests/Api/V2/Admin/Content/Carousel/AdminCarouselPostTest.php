<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de POST /admin/carousels
 */

namespace App\Tests\Api\V2\Admin\Content\Carousel;

use App\Api\V2\Resource\Admin\Content\Carousel\AdminCarousel;

class AdminCarouselPostTest extends AdminCarouselTestCase
{
    /**
     * Carrousel créé avec ses images et ses légendes, y compris l'image d'un autre utilisateur
     * @return void
     */
    public function testPost(): void
    {
        $headers = $this->contributorHeaders($user);
        $first = $this->createMedia();
        $second = $this->createMedia(fileName: 'autre.png');

        $response = $this->requestV2(
            'POST',
            '/admin/carousels',
            body: [
                'format' => 'thumbnails',
                'translations' => $this->titles('Accueil'),
                'images' => [
                    $this->image($second, ['fr' => ' Vue ', 'en' => '  ', 'es' => null]),
                    $this->image($first),
                ],
            ],
            headers: $headers,
        );
        $this->assertEquals(201, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminCarousel::class);
        $content = $this->decode($response);
        $this->assertSame(
            ['thumbnails', false, $user->getLogin()],
            [$content['format'], $content['disabled'], $content['author']['login']],
        );
        $this->assertSame([$second->getId(), $first->getId()], $this->mediaIds($content));
        $this->assertSame(['fr' => 'Vue', 'en' => null, 'es' => null], $this->captions($content['images'][0]));

        $this->em->clear();
        $path = '/admin/carousels/' . $content['id'];
        $read = $this->decode($this->requestV2('GET', $path, headers: $headers));
        $this->assertSame($content['images'], $read['images']);
        $this->assertSame([['create', 'AdminCarousel', (string) $content['id'], 'Accueil']], $this->logs());
    }

    /**
     * Un carrousel sans image s'enregistre
     * @return void
     */
    public function testWithoutImage(): void
    {
        $response = $this->requestV2(
            'POST',
            '/admin/carousels',
            body: ['format' => 'multiple', 'translations' => $this->titles('Vide')],
            headers: $this->contributorHeaders(),
        );
        $this->assertEquals(201, $response->getStatusCode());
        $this->assertSame([], $this->decode($response)['images']);
    }

    /**
     * Format, titres, images et légendes refusés sur leur champ
     * @return void
     */
    public function testValidation(): void
    {
        $headers = $this->contributorHeaders();
        $image = $this->createMedia();
        $trashed = $this->createMedia(customData: ['trashedAt' => new \DateTimeImmutable(), 'trashRoot' => true]);
        $document = $this->createMedia(content: '%PDF-1.4', fileName: 'notice.pdf');

        $this->assertSame(
            ['format', 'translations[1].title', 'translations'],
            $this->violations(
                [
                    'format' => 'mosaic',
                    'translations' => [
                        ['locale' => 'fr', 'title' => 'Accueil'],
                        ['locale' => 'en', 'title' => str_repeat('a', 256)],
                    ],
                ],
                $headers,
            ),
        );
        $this->assertSame(
            [
                'images[0].translations[1].locale',
                'images[0].translations[2].locale',
                'images[0].translations[0].caption',
                'images[1].media',
                'images[2].media',
                'images[3].media',
                'images[4].media',
            ],
            $this->violations(
                [
                    'format' => 'multiple',
                    'translations' => $this->titles('Accueil'),
                    'images' => [
                        [
                            'media' => '/api/v2/admin/medias/' . $image->getId(),
                            'translations' => [
                                ['locale' => 'fr', 'caption' => str_repeat('a', 256)],
                                ['locale' => 'de', 'caption' => 'Bild'],
                                ['locale' => 'fr', 'caption' => 'Doublon'],
                            ],
                        ],
                        $this->image($image),
                        $this->image($trashed),
                        $this->image($document),
                        ['media' => null],
                    ],
                ],
                $headers,
            ),
        );
        $this->assertSame(
            ['images'],
            $this->violations(
                [
                    'format' => 'multiple',
                    'translations' => $this->titles('Accueil'),
                    'images' => array_fill(0, 51, $this->image($image)),
                ],
                $headers,
            ),
        );
        $this->assertSame([], $this->logs());
    }

    /**
     * Champs en erreur d'une création refusée
     * @param array $body
     * @param array $headers
     * @return string[]
     */
    private function violations(array $body, array $headers): array
    {
        $response = $this->requestV2('POST', '/admin/carousels', body: $body, headers: $headers);
        return array_column($this->assertProblem($response, 422)['violations'], 'propertyPath');
    }
}
