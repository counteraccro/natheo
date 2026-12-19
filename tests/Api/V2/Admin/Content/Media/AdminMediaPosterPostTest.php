<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de POST /admin/media_posters
 */

namespace App\Tests\Api\V2\Admin\Content\Media;

use App\Api\V2\Resource\Admin\Content\Media\AdminMedia;
use App\Service\Global\Media\MediaStorage;
use App\Tests\Helper\Media\TestImage;

class AdminMediaPosterPostTest extends AdminMediaTestCase
{
    /**
     * La couverture d'une vidéo est rangée comme sa miniature et la vidéo est renvoyée
     * @return void
     */
    public function testReplace(): void
    {
        $headers = $this->contributorHeaders($user);
        $video = $this->createMedia(null, $user, content: $this->mp4(), fileName: 'film.mp4');
        $this->assertFalse($video->hasThumbnail());

        $response = $this->upload(
            '/admin/media_posters',
            ['media' => '/api/v2/admin/medias/' . $video->getId()],
            ['cover' => $this->uploadedFile(TestImage::png(320, 180), 'cover.png')],
            $headers,
        );
        $this->assertEquals(200, $response->getStatusCode(), (string) $response->getContent());
        $this->assertMatchesResourceItemJsonSchema(AdminMedia::class, 'admin_media_get');
        $content = $this->decode($response);
        $this->assertSame($video->getId(), $content['id']);
        $this->assertNotNull($content['thumbnailUrl']);
        $this->assertTrue($this->container->get(MediaStorage::class)->hasThumbnail($video->getPath()));
        $this->assertSame(
            [['update', (string) $video->getId()]],
            array_map(fn(array $log) => [$log[0], $log[1]], $this->logs()),
        );
    }

    /**
     * Couverture absente ou invalide (422), média qui n'est pas une vidéo (409), vidéo d'un autre (403)
     * @return void
     */
    public function testRefused(): void
    {
        $headers = $this->contributorHeaders($user);
        $video = $this->createMedia(null, $user, content: $this->mp4(), fileName: 'film.mp4');
        $image = $this->createMedia(null, $user);
        $other = $this->createMedia(null, null, content: $this->mp4(), fileName: 'autre.mp4');
        $cover = fn() => ['cover' => $this->uploadedFile(TestImage::png(), 'cover.png')];
        $iri = fn($media) => ['media' => '/api/v2/admin/medias/' . $media->getId()];

        $content = $this->assertProblem($this->upload('/admin/media_posters', $iri($video), [], $headers), 422);
        $this->assertSame('cover', $content['violations'][0]['propertyPath']);
        $content = $this->assertProblem(
            $this->upload(
                '/admin/media_posters',
                $iri($video),
                ['cover' => $this->uploadedFile("%PDF-1.4\n", 'cover.png')],
                $headers,
            ),
            422,
        );
        $this->assertSame('cover', $content['violations'][0]['propertyPath']);
        $this->assertProblem($this->upload('/admin/media_posters', $iri($image), $cover(), $headers), 409);
        $this->assertProblem($this->upload('/admin/media_posters', $iri($other), $cover(), $headers), 403);
    }
}
