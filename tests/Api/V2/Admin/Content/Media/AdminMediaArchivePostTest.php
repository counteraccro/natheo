<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de POST /admin/media_archives
 */

namespace App\Tests\Api\V2\Admin\Content\Media;

use App\Service\Api\Admin\Content\Media\ApiAdminMediaService;
use App\Tests\Helper\Media\TestImage;

class AdminMediaArchivePostTest extends AdminMediaTestCase
{
    /**
     * Médias à la racine de l'archive, dossiers avec leur arborescence, corbeille exclue, noms en double suffixés,
     * fichiers stockés sans compression
     * @return void
     */
    public function testArchive(): void
    {
        $headers = $this->contributorHeaders();
        $folder = $this->createMediaFolder(customData: ['name' => 'photos']);
        $child = $this->createMediaFolder($folder, customData: ['name' => 'été']);
        $this->createMediaFolder($folder, customData: ['name' => 'vide']);
        $this->createMediaFolder($folder, customData: ['name' => 'jeté', 'trashedAt' => new \DateTimeImmutable()]);
        $first = $this->createMedia(null, null, fileName: 'plage.png');
        $second = $this->createMedia(null, null, content: TestImage::png(10, 10), fileName: 'Plage.png');
        $trashed = $this->createMedia(
            null,
            null,
            ['trashedAt' => new \DateTimeImmutable()],
            TestImage::png(12, 12),
            'x.png',
        );
        $this->createMedia($child, null, content: TestImage::png(14, 14), fileName: 'dune.png');
        $this->createMedia($folder, null, content: TestImage::png(16, 16), fileName: 'mer.png');
        $this->createMedia($child, null, ['trashedAt' => new \DateTimeImmutable()], TestImage::png(18, 18), 'jete.png');

        $response = $this->requestV2(
            'POST',
            '/admin/media_archives',
            body: [
                'medias' => array_map(fn($media) => '/api/v2/admin/medias/' . $media->getId(), [
                    $first,
                    $second,
                    $trashed,
                ]),
                'folders' => ['/api/v2/admin/media_folders/' . $folder->getId()],
            ],
            headers: $headers,
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSame('application/zip', $response->headers->get('Content-Type'));
        $this->assertStringContainsString(
            'mediatheque-' . date('Y-m-d') . '.zip',
            (string) $response->headers->get('Content-Disposition'),
        );

        $zipPath = TestImage::file($this->client->getInternalResponse()->getContent());
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($zipPath));
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $names[] = $stat['name'];
            if (!str_ends_with($stat['name'], '/')) {
                $this->assertSame(\ZipArchive::CM_STORE, $stat['comp_method'], $stat['name']);
            }
        }
        $zip->close();
        unlink($zipPath);
        sort($names);
        $this->assertSame(
            [
                'Plage (2).png',
                'photos/',
                'photos/mer.png',
                'photos/vide/',
                'photos/été/',
                'photos/été/dune.png',
                'plage.png',
            ],
            $names,
        );
    }

    /**
     * Sélection vide (422) et archive au-delà de la limite (413)
     * @return void
     */
    public function testRefused(): void
    {
        $headers = $this->contributorHeaders();
        $content = $this->assertProblem(
            $this->requestV2(
                'POST',
                '/admin/media_archives',
                body: ['medias' => [], 'folders' => []],
                headers: $headers,
            ),
            422,
        );
        $this->assertSame('medias', $content['violations'][0]['propertyPath']);

        $media = $this->createMedia(null, null, ['size' => ApiAdminMediaService::ARCHIVE_MAX_SIZE + 1]);
        $content = $this->assertProblem(
            $this->requestV2(
                'POST',
                '/admin/media_archives',
                body: [
                    'medias' => ['/api/v2/admin/medias/' . $media->getId()],
                ],
                headers: $headers,
            ),
            413,
        );
        $this->assertSame(
            $this->translator->trans('media.error.archive_too_large', domain: 'media'),
            $content['detail'],
        );
    }

    /**
     * Session back-office et rôle contributeur exigés
     * @return void
     */
    public function testAccess(): void
    {
        $this->assertProblem($this->requestV2('POST', '/admin/media_archives', body: ['medias' => []]), 403);
    }
}
