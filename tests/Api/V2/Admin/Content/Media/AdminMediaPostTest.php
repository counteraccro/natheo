<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de POST /admin/medias
 */

namespace App\Tests\Api\V2\Admin\Content\Media;

use App\Api\V2\Resource\Admin\Content\Media\AdminMedia;
use App\Entity\Admin\Content\Media\Media;
use App\Service\Global\Media\MediaStorage;
use App\Tests\Helper\Media\TestImage;

class AdminMediaPostTest extends AdminMediaTestCase
{
    /**
     * Image rangée dans son dossier, titre de la langue par défaut, auteur, miniature et journal
     * @return void
     */
    public function testUploadImage(): void
    {
        $headers = $this->contributorHeaders($user);
        $folder = $this->createMediaFolder(customData: ['name' => 'photos']);

        $response = $this->upload(
            '/admin/medias',
            ['folder' => '/api/v2/admin/media_folders/' . $folder->getId(), 'title' => ' Plage '],
            ['file' => $this->uploadedFile(TestImage::jpeg(60, 30), 'Photo de plage.JPG')],
            $headers,
        );
        $this->assertEquals(201, $response->getStatusCode(), (string) $response->getContent());
        $this->assertMatchesResourceItemJsonSchema(AdminMedia::class);
        $content = $this->decode($response);
        $this->assertSame(
            ['Plage', 'Photo de plage.JPG', 'img', 'image/jpeg', 60, 30, $user->getLogin()],
            [
                $content['title'],
                $content['name'],
                $content['type'],
                $content['mimeType'],
                $content['width'],
                $content['height'],
                $content['author']['login'],
            ],
        );
        $this->assertSame($folder->getId(), $content['folderPath'][0]['id']);
        $this->assertNotNull($content['thumbnailUrl']);
        $this->assertSame(
            [['fr', 'Plage', null]],
            array_map(fn(array $t) => [$t['locale'], $t['title'], $t['alt']], $content['translations']),
        );

        $media = $this->em->getRepository(Media::class)->find($content['id']);
        $this->assertTrue($this->container->get(MediaStorage::class)->exists($media->getPath()));
        $this->assertSame([['create', (string) $media->getId(), 'Plage']], $this->logs());
    }

    /**
     * Sans titre, le nom du fichier sert de titre ; sans dossier, le média va à la racine
     * @return void
     */
    public function testUploadWithoutTitle(): void
    {
        $response = $this->upload(
            '/admin/medias',
            [],
            ['file' => $this->uploadedFile("%PDF-1.4\n", 'notice.pdf')],
            $this->contributorHeaders(),
        );
        $this->assertEquals(201, $response->getStatusCode());
        $content = $this->decode($response);
        $this->assertSame(
            ['notice.pdf', 'file', [], null],
            [$content['title'], $content['type'], $content['folderPath'], $content['thumbnailUrl']],
        );
    }

    /**
     * Une grande image reçoit l'adresse de sa taille intermédiaire
     * @return void
     */
    public function testUploadLargeImage(): void
    {
        $response = $this->upload(
            '/admin/medias',
            [],
            ['file' => $this->uploadedFile(TestImage::jpeg(2000, 1000, null), 'grande.jpg')],
            $this->contributorHeaders(),
        );
        $this->assertEquals(201, $response->getStatusCode(), (string) $response->getContent());
        $content = $this->decode($response);
        $this->assertSame(2000, $content['width']);
        $this->assertStringContainsString('/medium/', $content['mediumUrl']);
        $this->assertStringEndsWith('.webp', $content['mediumUrl']);
    }

    /**
     * Vidéo : dimensions et durée lues par le navigateur, couverture réencodée en miniature
     * @return void
     */
    public function testUploadVideo(): void
    {
        $response = $this->upload(
            '/admin/medias',
            ['width' => '1920', 'height' => '1080', 'duration' => '42'],
            [
                'file' => $this->uploadedFile($this->mp4(), 'film.mp4'),
                'cover' => $this->uploadedFile(TestImage::png(320, 180), 'cover.png'),
            ],
            $this->contributorHeaders(),
        );
        $this->assertEquals(201, $response->getStatusCode(), (string) $response->getContent());
        $content = $this->decode($response);
        $this->assertSame(
            ['video', 1920, 1080, 42],
            [$content['type'], $content['width'], $content['height'], $content['duration']],
        );
        $this->assertNotNull($content['thumbnailUrl']);
    }

    /**
     * Un fichier identique à un média hors corbeille répond 409 avec l'IRI de ce média, sauf avec allowDuplicate
     * @return void
     */
    public function testDuplicate(): void
    {
        $headers = $this->contributorHeaders();
        $bytes = TestImage::png(30, 30);
        $first = $this->decode(
            $this->upload('/admin/medias', [], ['file' => $this->uploadedFile($bytes, 'a.png')], $headers),
        );

        $content = $this->assertProblem(
            $this->upload('/admin/medias', [], ['file' => $this->uploadedFile($bytes, 'b.png')], $headers),
            409,
        );
        $this->assertSame($this->translator->trans('media.error.duplicate', domain: 'media'), $content['detail']);
        $this->assertSame('/api/v2/admin/medias/' . $first['id'], $content['instance']);

        $response = $this->upload(
            '/admin/medias',
            ['allowDuplicate' => 'true'],
            ['file' => $this->uploadedFile($bytes, 'b.png')],
            $headers,
        );
        $this->assertEquals(201, $response->getStatusCode());
        $this->assertCount(2, $this->em->getRepository(Media::class)->findAll());
    }

    /**
     * Fichier absent, type refusé, extension qui ne correspond pas au contenu, image trop grande, dossier à la corbeille,
     * couverture d'un fichier qui n'est pas une vidéo, durée invalide
     * @return void
     */
    public function testValidation(): void
    {
        $headers = $this->contributorHeaders();
        $trashed = $this->createMediaFolder(customData: ['trashedAt' => new \DateTimeImmutable(), 'trashRoot' => true]);

        $cases = [
            'file' => [[], []],
            'file ' => [[], ['file' => $this->uploadedFile('<?php echo 1;', 'script.php')]],
            'file  ' => [[], ['file' => $this->uploadedFile("%PDF-1.4\n", 'image.png')]],
            'file   ' => [[], ['file' => $this->uploadedFile(TestImage::pngHeader(20000, 20000), 'grande.png')]],
            'folder' => [
                ['folder' => '/api/v2/admin/media_folders/' . $trashed->getId()],
                ['file' => $this->uploadedFile(TestImage::png(), 'a.png')],
            ],
            'cover' => [
                [],
                [
                    'file' => $this->uploadedFile(TestImage::png(), 'a.png'),
                    'cover' => $this->uploadedFile(TestImage::png(), 'c.png'),
                ],
            ],
            'duration' => [['duration' => '-1'], ['file' => $this->uploadedFile($this->mp4(), 'film.mp4')]],
        ];
        foreach ($cases as $field => [$fields, $files]) {
            $content = $this->assertProblem($this->upload('/admin/medias', $fields, $files, $headers), 422);
            $this->assertSame(trim($field), $content['violations'][0]['propertyPath'], $field);
        }
        $this->assertSame([], $this->em->getRepository(Media::class)->findAll());
    }

    /**
     * Session back-office et rôle contributeur exigés
     * @return void
     */
    public function testAccess(): void
    {
        $file = ['file' => $this->uploadedFile(TestImage::png(), 'a.png')];
        $this->assertProblem($this->upload('/admin/medias', [], $file, $this->backOfficeTokenHeaders()), 403);
        $user = $this->createUser(['disabled' => false, 'anonymous' => false, 'roles' => ['ROLE_USER']]);
        $this->assertProblem($this->upload('/admin/medias', [], $file, $this->adminSessionHeaders($user)), 403);
    }
}
