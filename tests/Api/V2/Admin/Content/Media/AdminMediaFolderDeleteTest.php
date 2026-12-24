<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de DELETE /admin/media_folders/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Media;

use App\Entity\Admin\Content\Media\Media;
use App\Entity\Admin\Content\Media\MediaFolder;
use App\Service\Global\Media\MediaStorage;
use App\Service\Global\Media\MediaUrlBuilder;

class AdminMediaFolderDeleteTest extends AdminMediaTestCase
{
    /**
     * Le dossier jeté est effacé avec ce qui a été jeté avec lui et leurs fichiers ; ce qui avait été jeté à part
     * reste à la corbeille, rangé à la racine
     * @return void
     */
    public function testDelete(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $folder = $this->createMediaFolder(user: $user, customData: ['name' => 'photos']);
        $child = $this->createMediaFolder($folder, $user, ['name' => 'été']);
        $apart = $this->createMediaFolder($child, $user, ['name' => 'à part']);
        $apartChild = $this->createMediaFolder($apart, $user, ['name' => 'dedans']);
        $media = $this->createTitledMedia($child, $user, 'Plage');
        $before = $this->createTitledMedia($child, $user, 'Déjà jeté');
        $storage = $this->container->get(MediaStorage::class);
        $this->requestV2('PATCH', '/admin/medias/' . $before->getId(), body: ['trashed' => true], headers: $headers);
        $this->requestV2(
            'PATCH',
            '/admin/media_folders/' . $apart->getId(),
            body: ['trashed' => true],
            headers: $headers,
        );
        $this->requestV2(
            'PATCH',
            '/admin/media_folders/' . $folder->getId(),
            body: ['trashed' => true],
            headers: $headers,
        );
        $ids = [$folder->getId(), $child->getId(), $apart->getId(), $apartChild->getId(), $media->getId()];

        $response = $this->requestV2('DELETE', '/admin/media_folders/' . $ids[0], headers: $headers);
        $this->assertEquals(204, $response->getStatusCode(), (string) $response->getContent());
        $this->em->clear();
        $folders = $this->em->getRepository(MediaFolder::class);
        $this->assertNull($folders->find($ids[0]));
        $this->assertNull($folders->find($ids[1]));
        $this->assertNull($this->em->getRepository(Media::class)->find($ids[4]));
        $this->assertFalse($storage->isTrashed($media->getPath()));
        $this->assertFalse($storage->exists($media->getPath()));

        $keptApart = $folders->find($ids[2]);
        $this->assertSame([null, '/' . $ids[2] . '/'], [$keptApart->getParent(), $keptApart->getTreePath()]);
        $this->assertSame('/' . $ids[2] . '/' . $ids[3] . '/', $folders->find($ids[3])->getTreePath());
        $keptMedia = $this->em->getRepository(Media::class)->find($before->getId());
        $this->assertNull($keptMedia->getMediaFolder());
        $this->assertTrue($storage->isTrashed($before->getPath()));
        $this->assertSame([['delete', (string) $ids[0], 'photos']], array_slice($this->logs(), -1));
    }

    /**
     * Refusé hors de la corbeille, pour un dossier jeté avec son parent, quand un média est utilisé (409), quand la
     * suppression est désactivée ou que le contenu appartient à un autre (403)
     * @return void
     */
    public function testRefused(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $kept = $this->createMediaFolder(user: $user);
        $trashedAt = new \DateTimeImmutable('-1 hour');
        $folder = $this->createMediaFolder(user: $user, customData: ['trashedAt' => $trashedAt, 'trashRoot' => true]);
        $child = $this->createMediaFolder($folder, $user, ['trashedAt' => $trashedAt]);
        $used = $this->createTitledMedia($child, $user, 'Utilisée', ['trashedAt' => $trashedAt]);
        $this->createPage(
            customData: [
                'headerImg' => $this->container->get(MediaUrlBuilder::class)->url($used->getPath()),
            ],
        );
        $foreign = $this->createMediaFolder(user: $user, customData: ['trashedAt' => $trashedAt, 'trashRoot' => true]);
        $this->createTitledMedia($foreign, $this->createUserContributeur(), 'Autre', ['trashedAt' => $trashedAt]);

        foreach (
            [
                [$kept, 'media.error.folder.delete_not_trashed', []],
                [$child, 'media.error.folder.delete_not_trashed', []],
                [$folder, 'media.error.folder.delete_used', ['count' => 1]],
            ]
            as [$target, $key, $parameters]
        ) {
            $content = $this->assertProblem(
                $this->requestV2('DELETE', '/admin/media_folders/' . $target->getId(), headers: $headers),
                409,
            );
            $this->assertSame($this->translator->trans($key, $parameters, 'media'), $content['detail']);
        }
        $content = $this->assertProblem(
            $this->requestV2('DELETE', '/admin/media_folders/' . $foreign->getId(), headers: $headers),
            403,
        );
        $this->assertSame(
            $this->translator->trans('media.error.folder.forbidden_content', ['count' => 1], 'media'),
            $content['detail'],
        );

        $this->setAllowDelete(false);
        $this->assertProblem(
            $this->requestV2('DELETE', '/admin/media_folders/' . $foreign->getId(), headers: $this->adminHeaders()),
            403,
        );
        $this->assertSame([], $this->logs());
    }
}
