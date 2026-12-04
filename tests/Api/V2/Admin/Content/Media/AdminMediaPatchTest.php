<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de PATCH /admin/medias/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Media;

use App\Api\V2\Resource\Admin\Content\Media\AdminMedia;
use App\Service\Global\Media\MediaStorage;

class AdminMediaPatchTest extends AdminMediaTestCase
{
    /**
     * Traductions remplacées par langue, langue ajoutée, journal en update
     * @return void
     */
    public function testTranslations(): void
    {
        $headers = $this->contributorHeaders($user);
        $media = $this->createTitledMedia(null, $user, 'Plage');

        $response = $this->requestV2(
            'PATCH',
            '/admin/medias/' . $media->getId(),
            body: [
                'translations' => [
                    ['locale' => 'fr', 'title' => ' Dune ', 'alt' => 'Une dune au soleil'],
                    ['locale' => 'es', 'title' => 'Duna', 'alt' => null],
                ],
            ],
            headers: $headers,
        );
        $this->assertEquals(200, $response->getStatusCode(), (string) $response->getContent());
        $this->assertMatchesResourceItemJsonSchema(AdminMedia::class);
        $this->assertSame(
            [['fr', 'Dune', 'Une dune au soleil'], ['en', 'Plage en', null], ['es', 'Duna', null]],
            array_map(fn(array $t) => [$t['locale'], $t['title'], $t['alt']], $this->decode($response)['translations']),
        );
        $this->assertSame([['update', (string) $media->getId(), 'Dune']], $this->logs());
    }

    /**
     * Déplacement dans un dossier puis à la racine, journal en move ; dossier à la corbeille refusé
     * @return void
     */
    public function testMove(): void
    {
        $headers = $this->contributorHeaders($user);
        $media = $this->createTitledMedia(null, $user, 'Plage');
        $folder = $this->createMediaFolder(customData: ['name' => 'photos']);
        $trashed = $this->createMediaFolder(customData: ['trashedAt' => new \DateTimeImmutable(), 'trashRoot' => true]);
        $path = '/admin/medias/' . $media->getId();

        $content = $this->decode(
            $this->requestV2(
                'PATCH',
                $path,
                body: [
                    'folder' => '/api/v2/admin/media_folders/' . $folder->getId(),
                ],
                headers: $headers,
            ),
        );
        $this->assertSame($folder->getId(), $content['folderPath'][0]['id']);

        $content = $this->decode($this->requestV2('PATCH', $path, body: ['folder' => null], headers: $headers));
        $this->assertSame([], $content['folderPath']);

        $content = $this->assertProblem(
            $this->requestV2(
                'PATCH',
                $path,
                body: [
                    'folder' => '/api/v2/admin/media_folders/' . $trashed->getId(),
                ],
                headers: $headers,
            ),
            422,
        );
        $this->assertSame('folder', $content['violations'][0]['propertyPath']);
        $this->assertSame(['move', 'move'], array_column($this->logs(), 0));
    }

    /**
     * Corbeille : fichier hors du stockage servi, plus d'adresse ; un média jeté ne se modifie pas
     * @return void
     */
    public function testTrash(): void
    {
        $headers = $this->contributorHeaders($user);
        $media = $this->createTitledMedia($this->createMediaFolder(), $user, 'Plage');
        $storage = $this->container->get(MediaStorage::class);
        $path = '/admin/medias/' . $media->getId();

        $content = $this->decode($this->requestV2('PATCH', $path, body: ['trashed' => true], headers: $headers));
        $this->assertTrue($content['trashed']);
        $this->assertNull($content['url']);
        $this->assertFalse($storage->exists($media->getPath()));
        $this->assertTrue($storage->isTrashed($media->getPath()));

        $content = $this->assertProblem(
            $this->requestV2(
                'PATCH',
                $path,
                body: [
                    'translations' => [['locale' => 'fr', 'title' => 'Autre']],
                ],
                headers: $headers,
            ),
            409,
        );
        $this->assertSame($this->translator->trans('media.error.trashed', domain: 'media'), $content['detail']);

        $this->assertSame(['trash'], array_column($this->logs(), 0));
    }

    /**
     * Restauration à la racine quand le dossier est encore à la corbeille, fichier remis dans le stockage servi
     * @return void
     */
    public function testRestoreToRoot(): void
    {
        $headers = $this->contributorHeaders($user);
        $folder = $this->createMediaFolder(customData: ['trashedAt' => new \DateTimeImmutable(), 'trashRoot' => true]);
        $media = $this->createTitledMedia($folder, $user, 'Plage', [
            'trashedAt' => new \DateTimeImmutable(),
            'trashRoot' => true,
        ]);
        $storage = $this->container->get(MediaStorage::class);
        $storage->trash($media->getPath());

        $content = $this->decode(
            $this->requestV2(
                'PATCH',
                '/admin/medias/' . $media->getId(),
                body: ['trashed' => false],
                headers: $headers,
            ),
        );
        $this->assertFalse($content['trashed']);
        $this->assertSame([], $content['folderPath']);
        $this->assertTrue($storage->exists($media->getPath()));
        $this->assertSame([['restore', (string) $media->getId(), 'Plage']], $this->logs());
    }

    /**
     * Un média jeté avec son dossier se restaure avec le dossier
     * @return void
     */
    public function testRestoreInTrashedFolder(): void
    {
        $headers = $this->contributorHeaders($user);
        $media = $this->createTitledMedia(null, $user, 'Plage', [
            'trashedAt' => new \DateTimeImmutable(),
            'trashRoot' => false,
        ]);

        $content = $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/medias/' . $media->getId(),
                body: ['trashed' => false],
                headers: $headers,
            ),
            409,
        );
        $this->assertSame(
            $this->translator->trans('media.error.restore_in_folder', domain: 'media'),
            $content['detail'],
        );
    }

    /**
     * Titre vide dans la langue par défaut, langue inconnue ou en double
     * @return void
     */
    public function testValidation(): void
    {
        $headers = $this->contributorHeaders($user);
        $path = '/admin/medias/' . $this->createTitledMedia(null, $user, 'Plage')->getId();

        $content = $this->assertProblem(
            $this->requestV2(
                'PATCH',
                $path,
                body: [
                    'translations' => [
                        ['locale' => 'fr', 'title' => ' '],
                        ['locale' => 'de', 'title' => 'Strand'],
                        ['locale' => 'en', 'title' => 'Beach', 'alt' => str_repeat('a', 256)],
                        ['locale' => 'en', 'title' => 'Beach'],
                    ],
                ],
                headers: $headers,
            ),
            422,
        );
        $this->assertSame(
            ['translations[0].title', 'translations[1].locale', 'translations[2].alt', 'translations[3].locale'],
            array_column($content['violations'], 'propertyPath'),
        );
    }

    /**
     * Le média d'un autre se modifie par un admin, pas par un contributeur ; If-Match périmé refusé en 412
     * @return void
     */
    public function testRightsAndPrecondition(): void
    {
        $media = $this->createTitledMedia(null, $this->createUserContributeur(), 'Plage');
        $path = '/admin/medias/' . $media->getId();

        $content = $this->assertProblem(
            $this->requestV2('PATCH', $path, body: ['trashed' => true], headers: $this->contributorHeaders()),
            403,
        );
        $this->assertSame($this->translator->trans('media.error.forbidden', domain: 'media'), $content['detail']);

        $headers = $this->adminHeaders();
        $etag = (string) $this->requestV2('GET', $path, headers: $headers)->headers->get('ETag');
        $this->requestV2(
            'PATCH',
            $path,
            body: ['translations' => [['locale' => 'fr', 'title' => 'Dune']]],
            headers: $headers,
        );
        $this->assertProblem(
            $this->requestV2(
                'PATCH',
                $path,
                body: ['trashed' => true],
                headers: ['HTTP_IF_MATCH' => $etag, ...$headers],
            ),
            412,
        );
        $this->assertFalse($this->decode($this->requestV2('GET', $path, headers: $headers))['trashed']);
    }
}
