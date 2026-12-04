<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de GET /admin/media_folders et GET /admin/media_folders/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Media;

use App\Api\V2\Resource\Admin\Content\Media\AdminMediaFolder;
use App\Service\Global\Media\MediaUrlBuilder;
use Doctrine\DBAL\Connection;

class AdminMediaFolderGetCollectionTest extends AdminMediaTestCase
{
    /**
     * Sous-dossiers du parent demandé (racine sans parent) triés par nom, chemin, statistiques du sous-arbre,
     * aperçus et droits
     * @return void
     */
    public function testCollection(): void
    {
        $headers = $this->contributorHeaders($user);
        $photos = $this->createMediaFolder(user: $user, customData: ['name' => 'photos']);
        $archives = $this->createMediaFolder(customData: ['name' => 'Archives']);
        $summer = $this->createMediaFolder($photos, customData: ['name' => 'été']);
        $this->createMediaFolder($photos, customData: ['name' => 'jeté', 'trashedAt' => new \DateTimeImmutable()]);
        $first = $this->createTitledMedia($photos, $user, 'Un');
        $second = $this->createTitledMedia($summer, $user, 'Deux');
        $third = $this->createTitledMedia($summer, $user, 'Trois');
        $fourth = $this->createTitledMedia($summer, $user, 'Quatre');
        $this->createTitledMedia($summer, $user, 'Jeté', [
            'trashedAt' => new \DateTimeImmutable(),
            'trashRoot' => true,
        ]);
        $url = $this->container->get(MediaUrlBuilder::class);

        $response = $this->requestV2('GET', '/admin/media_folders', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminMediaFolder::class);
        $content = $this->decode($response);
        $this->assertSame([$archives->getId(), $photos->getId()], array_column($content['member'], 'id'));
        [$archivesItem, $photosItem] = $content['member'];
        $size = $first->getSize() + $second->getSize() + $third->getSize() + $fourth->getSize();
        $this->assertSame([4, $size, 1], [$photosItem['mediaCount'], $photosItem['size'], $photosItem['folderCount']]);
        $this->assertSame(
            array_map(fn($media) => $url->thumbnailUrl($media->getPath()), [$fourth, $third, $second]),
            $photosItem['previewUrls'],
        );
        $this->assertSame([], $photosItem['folderPath']);
        $this->assertTrue($photosItem['permissions']['edit']);
        $this->assertSame($user->getLogin(), $photosItem['author']['login']);
        $this->assertSame(
            [0, 0, 0, []],
            [
                $archivesItem['mediaCount'],
                $archivesItem['size'],
                $archivesItem['folderCount'],
                $archivesItem['previewUrls'],
            ],
        );
        $this->assertFalse($archivesItem['permissions']['edit']);
        $this->assertNull($archivesItem['author']);

        $content = $this->decode(
            $this->requestV2('GET', '/admin/media_folders?parent=' . $photos->getId(), headers: $headers),
        );
        $this->assertSame([$summer->getId()], array_column($content['member'], 'id'));
        $this->assertSame(
            [[$photos->getId(), 'photos']],
            array_map(fn(array $item) => [$item['id'], $item['name']], $content['member'][0]['folderPath']),
        );
        $this->assertSame(3, $content['member'][0]['mediaCount']);
    }

    /**
     * Corbeille avec le contenu jeté avec le dossier, recherche dans toute la médiathèque, auteur, tri, arbre complet
     * @return void
     */
    public function testFilters(): void
    {
        $headers = $this->contributorHeaders($user);
        $photos = $this->createMediaFolder(user: $user, customData: ['name' => 'photos']);
        $summer = $this->createMediaFolder($photos, customData: ['name' => 'Été 2026']);
        $trashedAt = new \DateTimeImmutable('-1 hour');
        $trashed = $this->createMediaFolder(
            customData: ['name' => 'vieux', 'trashedAt' => $trashedAt, 'trashRoot' => true],
        );
        $inside = $this->createMediaFolder($trashed, customData: ['name' => 'été 2020', 'trashedAt' => $trashedAt]);
        $this->createTitledMedia($inside, $user, 'Jeté avec', ['trashedAt' => $trashedAt]);
        $this->createTitledMedia($inside, $user, 'Jeté avant', [
            'trashedAt' => new \DateTimeImmutable(),
            'trashRoot' => true,
        ]);

        $this->assertSame([$trashed->getId()], $this->ids('/admin/media_folders?trash=true', $headers));
        $content = $this->decode($this->requestV2('GET', '/admin/media_folders?trash=true', headers: $headers));
        $this->assertSame(
            [1, 1, []],
            [
                $content['member'][0]['mediaCount'],
                $content['member'][0]['folderCount'],
                $content['member'][0]['previewUrls'],
            ],
        );
        $this->assertTrue($content['member'][0]['trashed']);
        $this->assertSame(
            [$summer->getId()],
            $this->ids('/admin/media_folders?search=' . rawurlencode('ÉTÉ'), $headers),
        );
        $this->assertSame([$photos->getId()], $this->ids('/admin/media_folders?author=me', $headers));
        $this->assertSame(
            [$photos->getId(), $summer->getId()],
            $this->ids('/admin/media_folders?order[name]=desc&search=t', $headers),
        );

        $content = $this->decode($this->requestV2('GET', '/admin/media_folders?tree=true', headers: $headers));
        $this->assertSame([$summer->getId(), $photos->getId()], array_column($content['member'], 'id'));
        $this->assertSame(
            [[$photos->getId(), 'photos']],
            array_map(fn(array $item) => [$item['id'], $item['name']], $content['member'][0]['folderPath']),
        );
        $this->assertSame(2, $content['totalItems']);

        $this->assertProblem($this->requestV2('GET', '/admin/media_folders?tree=oui', headers: $headers), 422);
    }

    /**
     * Détail d'un dossier : chemin, statistiques, aperçus, version dans l'ETag
     * @return void
     */
    public function testItem(): void
    {
        $headers = $this->contributorHeaders($user);
        $photos = $this->createMediaFolder(customData: ['name' => 'photos']);
        $summer = $this->createMediaFolder($photos, $user, ['name' => 'été']);
        $media = $this->createTitledMedia($summer, $user, 'Plage');

        $response = $this->requestV2('GET', '/admin/media_folders/' . $summer->getId(), headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminMediaFolder::class);
        $this->assertNotNull($response->headers->get('ETag'));
        $content = $this->decode($response);
        $this->assertSame(
            ['été', 1, $media->getSize(), 0],
            [$content['name'], $content['mediaCount'], $content['size'], $content['folderCount']],
        );
        $this->assertSame([$photos->getId()], array_column($content['folderPath'], 'id'));
        $this->assertCount(1, $content['previewUrls']);

        $this->assertProblem($this->requestV2('GET', '/admin/media_folders/999999', headers: $headers), 404);
    }

    /**
     * La requête SQL renvoyée au super administrateur s'exécute sur la base et rend les mêmes dossiers, dans le même
     * ordre, que la réponse
     * @return void
     */
    public function testSqlQuery(): void
    {
        $user = $this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]);
        $headers = $this->adminSessionHeaders($user);
        $photos = $this->createMediaFolder(user: $user, customData: ['name' => "L'été ? 100% \\ a_b"]);
        $this->createMediaFolder($photos, customData: ['name' => 'Sous-dossier']);
        $this->createMediaFolder(customData: ['name' => 'Autre']);
        $this->createMediaFolder(
            customData: ['name' => 'Jeté', 'trashedAt' => new \DateTimeImmutable(), 'trashRoot' => true],
        );
        $this->createTitledMedia($photos, $user, 'Plage');
        $connection = $this->container->get(Connection::class);

        foreach (
            [
                '/admin/media_folders?sql=true',
                '/admin/media_folders?sql=true&parent=' . $photos->getId(),
                '/admin/media_folders?sql=true&search=' . rawurlencode("L'ÉTÉ ? 100% \\ A_B"),
                '/admin/media_folders?sql=true&trash=true',
                '/admin/media_folders?sql=true&author=me&order[createdAt]=desc',
                '/admin/media_folders?sql=true&order[name]=desc&itemsPerPage=1&page=2',
            ]
            as $path
        ) {
            $response = $this->requestV2('GET', $path, headers: $headers);
            $this->assertEquals(200, $response->getStatusCode(), $path);
            $content = $this->decode($response);
            $this->assertNotSame([], $content['member'], $path);
            $this->assertStringNotContainsString('password', $content['sql'], $path);
            $rows = $connection->executeQuery($content['sql'])->fetchAllAssociative();
            $this->assertSame(
                array_column($content['member'], 'id'),
                array_map(fn(array $row) => (int) reset($row), $rows),
                $path . "\n" . $content['sql'],
            );
        }
    }

    /**
     * Session back-office et rôle contributeur exigés
     * @return void
     */
    public function testAccess(): void
    {
        $path = '/admin/media_folders';
        $this->assertEquals(401, $this->requestV2('GET', $path, self::HEADER_NONE)->getStatusCode());
        $this->assertProblem($this->requestV2('GET', $path), 403);
        $user = $this->createUser(['disabled' => false, 'anonymous' => false, 'roles' => ['ROLE_USER']]);
        $this->assertProblem($this->requestV2('GET', $path, headers: $this->adminSessionHeaders($user)), 403);
    }
}
