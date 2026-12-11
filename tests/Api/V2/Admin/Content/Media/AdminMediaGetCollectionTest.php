<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de GET /admin/medias
 */

namespace App\Tests\Api\V2\Admin\Content\Media;

use App\Api\V2\Resource\Admin\Content\Media\AdminMedia;
use App\Service\Global\Media\MediaUrlBuilder;
use Doctrine\DBAL\Connection;

class AdminMediaGetCollectionTest extends AdminMediaTestCase
{
    /**
     * Médias du dossier demandé (racine sans dossier), titre de la langue de contenu, chemin du dossier, URL,
     * usages et droits
     * @return void
     */
    public function testCollection(): void
    {
        $headers = $this->contributorHeaders($user);
        $folder = $this->createMediaFolder(customData: ['name' => 'photos']);
        $child = $this->createMediaFolder($folder, customData: ['name' => 'été']);
        $root = $this->createTitledMedia(null, $user, 'Racine');
        $mine = $this->createTitledMedia($child, $user, 'Plage', ['createdAt' => new \DateTimeImmutable('-1 day')]);
        $other = $this->createTitledMedia($child, null, 'Dune');
        $this->createTitledMedia($child, $user, 'Jeté', ['trashedAt' => new \DateTimeImmutable(), 'trashRoot' => true]);
        $url = $this->container->get(MediaUrlBuilder::class);
        $this->createPage(customData: ['headerImg' => $url->url($mine->getPath())]);

        $response = $this->requestV2('GET', '/admin/medias', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminMedia::class);
        $content = $this->decode($response);
        $this->assertSame([$root->getId()], array_column($content['member'], 'id'));
        $this->assertSame([], $content['member'][0]['folderPath']);
        $this->assertArrayNotHasKey('sql', $content);

        $content = $this->decode($this->requestV2('GET', '/admin/medias?folder=' . $child->getId(), headers: $headers));
        $this->assertSame([$other->getId(), $mine->getId()], array_column($content['member'], 'id'));
        [$otherItem, $mineItem] = $content['member'];
        $this->assertSame(
            ['Plage', 'alt Plage', 'img', 1, $user->getLogin()],
            [
                $mineItem['title'],
                $mineItem['alt'],
                $mineItem['type'],
                $mineItem['usageCount'],
                $mineItem['author']['login'],
            ],
        );
        $this->assertSame(
            [['photos', $folder->getId()], ['été', $child->getId()]],
            array_map(fn(array $item) => [$item['name'], $item['id']], $mineItem['folderPath']),
        );
        $this->assertSame($url->url($mine->getPath()), $mineItem['url']);
        $this->assertSame($url->thumbnailUrl($mine->getPath()), $mineItem['thumbnailUrl']);
        $this->assertArrayNotHasKey('translations', $mineItem);
        $this->assertTrue($mineItem['permissions']['edit']);
        $this->assertFalse($otherItem['permissions']['edit']);
        $this->assertNull($otherItem['author']);

        $content = $this->decode(
            $this->requestV2('GET', '/admin/medias?locale=en&folder=' . $child->getId(), headers: $headers),
        );
        $this->assertSame(['Dune en', 'alt Dune'], [$content['member'][0]['title'], $content['member'][0]['alt']]);
    }

    /**
     * Corbeille, recherche dans toute la médiathèque, type, texte alternatif manquant, auteur, tri et pagination
     * @return void
     */
    public function testFilters(): void
    {
        $headers = $this->contributorHeaders($user);
        $folder = $this->createMediaFolder();
        $alpha = $this->createTitledMedia($folder, $user, 'Alpha', ['createdAt' => new \DateTimeImmutable('-3 days')]);
        $beta = $this->createTitledMedia(null, null, 'Beta', ['createdAt' => new \DateTimeImmutable('-2 days')]);
        $pdf = $this->createMedia(
            null,
            $user,
            ['createdAt' => new \DateTimeImmutable('-1 day')],
            "%PDF-1.4\n",
            'notice.pdf',
        );
        $trashed = $this->createTitledMedia(null, $user, 'Alpha jeté', [
            'trashedAt' => new \DateTimeImmutable(),
            'trashRoot' => true,
        ]);
        $this->createTitledMedia($folder, $user, 'Alpha dans un dossier jeté', [
            'trashedAt' => new \DateTimeImmutable(),
            'trashRoot' => false,
        ]);
        $beta->getMediaTranslationByLocale('fr')->setAlt('');
        $pdf->getMediaTranslationByLocale('fr')->setTitle('Zeta');
        $this->em->flush();

        $this->assertSame([$trashed->getId()], $this->ids('/admin/medias?trash=true', $headers));
        $this->assertSame([$alpha->getId()], $this->ids('/admin/medias?search=ALPH', $headers));
        $this->assertSame([$trashed->getId()], $this->ids('/admin/medias?search=alph&trash=true', $headers));
        $this->assertSame([$pdf->getId()], $this->ids('/admin/medias?search=notice', $headers));
        $this->assertSame([$pdf->getId()], $this->ids('/admin/medias?type=file', $headers));
        $this->assertSame([$beta->getId()], $this->ids('/admin/medias?missingAlt=true', $headers));
        $this->assertSame([$pdf->getId()], $this->ids('/admin/medias?author=me', $headers));
        $this->assertSame([$beta->getId(), $pdf->getId()], $this->ids('/admin/medias?order[createdAt]=asc', $headers));
        $this->assertSame([$beta->getId(), $pdf->getId()], $this->ids('/admin/medias?order[title]=asc', $headers));
        $this->assertSame([$beta->getId()], $this->ids('/admin/medias?itemsPerPage=1&page=2', $headers));

        $this->assertProblem($this->requestV2('GET', '/admin/medias?type=autre', headers: $headers), 422);
        $this->assertProblem($this->requestV2('GET', '/admin/medias?trash=oui', headers: $headers), 422);
    }

    /**
     * La requête SQL renvoyée au super administrateur s'exécute sur la base et rend les mêmes médias, dans le même
     * ordre, que la réponse
     * @return void
     */
    public function testSqlQuery(): void
    {
        $user = $this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]);
        $headers = $this->adminSessionHeaders($user);
        $folder = $this->createMediaFolder();
        $this->createTitledMedia($folder, $user, "L'été ? 100% \\ a_b", [
            'createdAt' => new \DateTimeImmutable('-1 day'),
        ]);
        $this->createTitledMedia($folder, $user, 'Autre');
        $this->createTitledMedia(null, null, 'Racine');
        $this->createTitledMedia(null, $user, 'Jeté', ['trashedAt' => new \DateTimeImmutable(), 'trashRoot' => true]);
        $connection = $this->container->get(Connection::class);

        foreach (
            [
                '/admin/medias?sql=true',
                '/admin/medias?sql=true&folder=' . $folder->getId() . '&order[title]=desc',
                '/admin/medias?sql=true&search=' . rawurlencode("L'ÉTÉ ? 100% \\ A_B") . '&locale=en',
                '/admin/medias?sql=true&trash=true&author=me',
                '/admin/medias?sql=true&missingAlt=false&type=img&order[size]=asc&itemsPerPage=1&page=2&folder=' .
                $folder->getId(),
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
        $this->assertEquals(401, $this->requestV2('GET', '/admin/medias', self::HEADER_NONE)->getStatusCode());
        $this->assertProblem($this->requestV2('GET', '/admin/medias'), 403);
        $user = $this->createUser(['disabled' => false, 'anonymous' => false, 'roles' => ['ROLE_USER']]);
        $this->assertProblem($this->requestV2('GET', '/admin/medias', headers: $this->adminSessionHeaders($user)), 403);
    }
}
