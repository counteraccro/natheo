<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de GET /admin/medias/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Media;

use App\Api\V2\Resource\Admin\Content\Media\AdminMedia;
use App\Service\Global\Media\MediaUrlBuilder;

class AdminMediaGetTest extends AdminMediaTestCase
{
    /**
     * Traductions dans l'ordre du site, chemin du dossier, usages, ETag, 404
     * @return void
     */
    public function testGet(): void
    {
        $headers = $this->contributorHeaders($user);
        $folder = $this->createMediaFolder(customData: ['name' => 'photos']);
        $media = $this->createTitledMedia($folder, $user, 'Plage');
        $url = $this->container->get(MediaUrlBuilder::class);
        $this->createPage(customData: ['headerImg' => $url->url($media->getPath())]);

        $response = $this->requestV2('GET', '/admin/medias/' . $media->getId() . '?locale=es', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminMedia::class);
        $this->assertNotNull($response->headers->get('ETag'));
        $content = $this->decode($response);
        $this->assertSame(['Plage', 'alt Plage'], [$content['title'], $content['alt']]);
        $this->assertSame(
            [['fr', 'Plage', 'alt Plage'], ['en', 'Plage en', null]],
            array_map(fn(array $t) => [$t['locale'], $t['title'], $t['alt']], $content['translations']),
        );
        $this->assertSame(
            [['id' => $folder->getId(), 'name' => 'photos']],
            array_map(fn(array $item) => array_diff_key($item, ['@type' => true]), $content['folderPath']),
        );
        $this->assertSame(
            [1, 'image.png', 'image/png', 'png', false, null],
            [
                $content['usageCount'],
                $content['name'],
                $content['mimeType'],
                $content['extension'],
                $content['trashed'],
                $content['trashedAt'],
            ],
        );
        $this->assertGreaterThan(0, $content['width']);

        $content = $this->assertProblem($this->requestV2('GET', '/admin/medias/999999', headers: $headers), 404);
        $this->assertSame($this->translator->trans('media.error.not_found', domain: 'media'), $content['detail']);
    }

    /**
     * Un média à la corbeille n'a ni adresse ni miniature
     * @return void
     */
    public function testTrashed(): void
    {
        $headers = $this->contributorHeaders($user);
        $media = $this->createTitledMedia(null, $user, 'Jeté', [
            'trashedAt' => new \DateTimeImmutable(),
            'trashRoot' => true,
        ]);

        $content = $this->decode($this->requestV2('GET', '/admin/medias/' . $media->getId(), headers: $headers));
        $this->assertTrue($content['trashed']);
        $this->assertNotNull($content['trashedAt']);
        $this->assertNull($content['url']);
        $this->assertNull($content['thumbnailUrl']);
    }

    /**
     * Session back-office et rôle contributeur exigés
     * @return void
     */
    public function testAccess(): void
    {
        $path = '/admin/medias/' . $this->createTitledMedia(null, null, 'Plage')->getId();

        $this->assertEquals(401, $this->requestV2('GET', $path, self::HEADER_NONE)->getStatusCode());
        $this->assertProblem($this->requestV2('GET', $path), 403);
        $this->assertProblem($this->requestV2('GET', $path, headers: $this->backOfficeTokenHeaders()), 403);
    }
}
