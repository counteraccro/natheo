<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de GET /admin/media_library
 */

namespace App\Tests\Api\V2\Admin\Content\Media;

use App\Api\V2\Resource\Admin\Content\Media\AdminMediaLibrary;

class AdminMediaLibraryGetTest extends AdminMediaTestCase
{
    /**
     * Médias hors corbeille de toute la médiathèque et leur poids ; corbeille comptée par élément jeté lui-même
     * @return void
     */
    public function testTotals(): void
    {
        $headers = $this->contributorHeaders($user);
        $folder = $this->createMediaFolder(user: $user);
        $this->createMedia(null, $user, ['size' => 100]);
        $this->createMedia($this->createMediaFolder($folder, $user), $user, ['size' => 200]);
        $this->createMedia(null, $user, ['size' => 50, 'trashedAt' => new \DateTimeImmutable(), 'trashRoot' => true]);
        $trashed = $this->createMediaFolder(
            user: $user,
            customData: [
                'trashedAt' => new \DateTimeImmutable(),
                'trashRoot' => true,
            ],
        );
        $this->createMediaFolder($trashed, $user, ['trashedAt' => new \DateTimeImmutable(), 'trashRoot' => false]);
        $this->createMedia($trashed, $user, [
            'size' => 400,
            'trashedAt' => new \DateTimeImmutable(),
            'trashRoot' => false,
        ]);

        $response = $this->requestV2('GET', '/admin/media_library', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminMediaLibrary::class);
        $content = $this->decode($response);
        $this->assertSame([2, 300, 2], [$content['mediaCount'], $content['size'], $content['trashCount']]);
    }

    /**
     * Session back-office et rôle contributeur exigés
     * @return void
     */
    public function testAccess(): void
    {
        $this->assertProblem($this->requestV2('GET', '/admin/media_library'), 403);
    }
}
