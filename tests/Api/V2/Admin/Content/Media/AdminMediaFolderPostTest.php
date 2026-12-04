<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de POST /admin/media_folders
 */

namespace App\Tests\Api\V2\Admin\Content\Media;

use App\Api\V2\Resource\Admin\Content\Media\AdminMediaFolder;
use App\Entity\Admin\Content\Media\MediaFolder;

class AdminMediaFolderPostTest extends AdminMediaTestCase
{
    /**
     * Dossier créé à la racine puis dans le dossier d'un autre, chemin d'identifiants, propriétaire, journal
     * @return void
     */
    public function testCreate(): void
    {
        $headers = $this->contributorHeaders($user);
        $parent = $this->createMediaFolder(customData: ['name' => 'photos']);

        $response = $this->requestV2('POST', '/admin/media_folders', body: ['name' => ' Été '], headers: $headers);
        $this->assertEquals(201, $response->getStatusCode(), (string) $response->getContent());
        $this->assertMatchesResourceItemJsonSchema(AdminMediaFolder::class);
        $content = $this->decode($response);
        $this->assertSame(
            ['Été', [], $user->getLogin(), true],
            [$content['name'], $content['folderPath'], $content['author']['login'], $content['permissions']['edit']],
        );

        $content = $this->decode(
            $this->requestV2(
                'POST',
                '/admin/media_folders',
                body: ['name' => 'Été', 'parent' => '/api/v2/admin/media_folders/' . $parent->getId()],
                headers: $headers,
            ),
        );
        $this->assertSame([$parent->getId()], array_column($content['folderPath'], 'id'));
        $this->em->clear();
        $folder = $this->em->getRepository(MediaFolder::class)->find($content['id']);
        $this->assertSame('/' . $parent->getId() . '/' . $content['id'] . '/', $folder->getTreePath());
        $this->assertSame(['create', 'create'], array_column($this->logs(), 0));
        $this->assertSame('Été', $this->logs()[1][2]);
    }

    /**
     * Nom vide, trop long, avec barre oblique ou déjà pris dans le parent (sans tenir compte de la casse), parent
     * à la corbeille
     * @return void
     */
    public function testInvalid(): void
    {
        $headers = $this->contributorHeaders();
        $parent = $this->createMediaFolder(customData: ['name' => 'photos']);
        $this->createMediaFolder($parent, customData: ['name' => 'Été']);
        $this->createMediaFolder(
            customData: ['name' => 'jeté', 'trashedAt' => new \DateTimeImmutable(), 'trashRoot' => true],
        );
        $trashed = $this->createMediaFolder(customData: ['trashedAt' => new \DateTimeImmutable(), 'trashRoot' => true]);
        $parentIri = '/api/v2/admin/media_folders/' . $parent->getId();

        foreach (
            [
                [['name' => ' '], 'name', 'media.error.folder.name_blank', []],
                [['name' => str_repeat('a', 151)], 'name', 'media.error.folder.name_length', ['{max}' => 150]],
                [['name' => 'a/b'], 'name', 'media.error.folder.name_slash', []],
                [
                    ['name' => 'ÉTÉ', 'parent' => $parentIri],
                    'name',
                    'media.error.folder.name_taken',
                    ['{name}' => 'ÉTÉ'],
                ],
                [
                    ['name' => 'Nouveau', 'parent' => '/api/v2/admin/media_folders/' . $trashed->getId()],
                    'parent',
                    'media.error.folder_trashed',
                    [],
                ],
            ]
            as [$body, $field, $key, $parameters]
        ) {
            $content = $this->assertProblem(
                $this->requestV2('POST', '/admin/media_folders', body: $body, headers: $headers),
                422,
            );
            $this->assertSame([$field], array_column($content['violations'], 'propertyPath'), $key);
            $this->assertSame(
                $this->translator->trans($key, $parameters, 'media'),
                $content['violations'][0]['message'],
            );
        }

        $response = $this->requestV2('POST', '/admin/media_folders', body: ['name' => 'Jeté'], headers: $headers);
        $this->assertEquals(201, $response->getStatusCode());
        $this->assertSame(['create'], array_column($this->logs(), 0));
    }
}
