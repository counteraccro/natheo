<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de PATCH /admin/media_folders/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Media;

use App\Api\V2\Resource\Admin\Content\Media\AdminMediaFolder;
use App\Entity\Admin\Content\Media\Media;
use App\Entity\Admin\Content\Media\MediaFolder;
use App\Service\Global\Media\MediaStorage;

class AdminMediaFolderPatchTest extends AdminMediaTestCase
{
    /**
     * Renommage, journal en update ; nom pris dans le parent refusé
     * @return void
     */
    public function testRename(): void
    {
        $headers = $this->contributorHeaders($user);
        $folder = $this->createMediaFolder(user: $user, customData: ['name' => 'photos']);
        $this->createMediaFolder(customData: ['name' => 'Archives']);
        $path = '/admin/media_folders/' . $folder->getId();

        $response = $this->requestV2('PATCH', $path, body: ['name' => 'Images'], headers: $headers);
        $this->assertEquals(200, $response->getStatusCode(), (string) $response->getContent());
        $this->assertMatchesResourceItemJsonSchema(AdminMediaFolder::class);
        $this->assertSame('Images', $this->decode($response)['name']);

        $content = $this->assertProblem(
            $this->requestV2('PATCH', $path, body: ['name' => 'archives'], headers: $headers),
            422,
        );
        $this->assertSame(['name'], array_column($content['violations'], 'propertyPath'));
        $this->assertSame([['update', (string) $folder->getId(), 'Images']], $this->logs());
    }

    /**
     * Déplacement avec le sous-arbre (chemins d'identifiants recalculés), puis à la racine ; vers lui-même, un
     * descendant ou un parent qui a déjà ce nom refusé
     * @return void
     */
    public function testMove(): void
    {
        $headers = $this->contributorHeaders($user);
        $folder = $this->createMediaFolder(user: $user, customData: ['name' => 'photos']);
        $child = $this->createMediaFolder($folder, $user, ['name' => 'été']);
        $target = $this->createMediaFolder(customData: ['name' => 'archives']);
        $this->createMediaFolder($target, customData: ['name' => 'PHOTOS 2']);
        $this->createTitledMedia($child, $user, 'Plage');
        $path = '/admin/media_folders/' . $folder->getId();
        $iri = fn(MediaFolder $f) => '/api/v2/admin/media_folders/' . $f->getId();

        $content = $this->decode(
            $this->requestV2('PATCH', $path, body: ['parent' => $iri($target)], headers: $headers),
        );
        $this->assertSame([$target->getId()], array_column($content['folderPath'], 'id'));
        $this->assertSame(1, $content['mediaCount']);
        $this->em->clear();
        $this->assertSame(
            '/' . $target->getId() . '/' . $folder->getId() . '/' . $child->getId() . '/',
            $this->em->getRepository(MediaFolder::class)->find($child->getId())->getTreePath(),
        );

        foreach ([$folder, $child] as $refused) {
            $content = $this->assertProblem(
                $this->requestV2('PATCH', $path, body: ['parent' => $iri($refused)], headers: $headers),
                422,
            );
            $this->assertSame(
                $this->translator->trans('media.error.folder.parent_descendant', domain: 'media'),
                $content['violations'][0]['message'],
            );
        }
        $content = $this->assertProblem(
            $this->requestV2('PATCH', $path, body: ['name' => 'Photos 2'], headers: $headers),
            422,
        );
        $this->assertSame(['name'], array_column($content['violations'], 'propertyPath'));

        $content = $this->decode($this->requestV2('PATCH', $path, body: ['parent' => null], headers: $headers));
        $this->assertSame([], $content['folderPath']);
        $this->em->clear();
        $this->assertSame(
            '/' . $folder->getId() . '/' . $child->getId() . '/',
            $this->em->getRepository(MediaFolder::class)->find($child->getId())->getTreePath(),
        );
        $this->assertSame(['move', 'move'], array_column($this->logs(), 0));
    }

    /**
     * Corbeille du sous-arbre à la même date, fichiers non servis ; ce qui était déjà jeté reste à part. Un dossier
     * à la corbeille ne se modifie pas, sa restauration remet tout ce qui a été jeté avec lui
     * @return void
     */
    public function testTrashAndRestore(): void
    {
        $headers = $this->contributorHeaders($user);
        $folder = $this->createMediaFolder(user: $user, customData: ['name' => 'photos']);
        $child = $this->createMediaFolder($folder, $user, ['name' => 'été']);
        $media = $this->createTitledMedia($child, $user, 'Plage');
        $before = $this->createTitledMedia($child, $user, 'Déjà jeté');
        $storage = $this->container->get(MediaStorage::class);
        $this->requestV2('PATCH', '/admin/medias/' . $before->getId(), body: ['trashed' => true], headers: $headers);
        $path = '/admin/media_folders/' . $folder->getId();

        $content = $this->decode($this->requestV2('PATCH', $path, body: ['trashed' => true], headers: $headers));
        $this->assertTrue($content['trashed']);
        $this->assertSame([], $content['previewUrls']);
        $this->assertTrue($storage->isTrashed($media->getPath()));
        $this->assertSame([$folder->getId()], $this->ids('/admin/media_folders?trash=true', $headers));
        $this->assertSame([$before->getId()], $this->ids('/admin/medias?trash=true', $headers));
        $this->em->clear();
        $trashedChild = $this->em->getRepository(MediaFolder::class)->find($child->getId());
        $trashedMedia = $this->em->getRepository(Media::class)->find($media->getId());
        $this->assertEquals($trashedChild->getTrashedAt(), $trashedMedia->getTrashedAt());
        $this->assertFalse($trashedChild->isTrashRoot());
        $this->assertFalse($trashedMedia->isTrashRoot());

        $content = $this->assertProblem(
            $this->requestV2('PATCH', $path, body: ['name' => 'Autre'], headers: $headers),
            409,
        );
        $this->assertSame($this->translator->trans('media.error.folder.trashed', domain: 'media'), $content['detail']);
        $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/media_folders/' . $child->getId(),
                body: ['trashed' => false],
                headers: $headers,
            ),
            409,
        );

        $content = $this->decode($this->requestV2('PATCH', $path, body: ['trashed' => false], headers: $headers));
        $this->assertFalse($content['trashed']);
        $this->assertSame(1, $content['mediaCount']);
        $this->assertTrue($storage->exists($media->getPath()));
        $this->assertTrue($storage->isTrashed($before->getPath()));
        $this->assertSame([$before->getId()], $this->ids('/admin/medias?trash=true', $headers));
        $this->assertSame(['trash', 'trash', 'restore'], array_column($this->logs(), 0));
    }

    /**
     * Restauration à la racine quand le parent est encore à la corbeille, nom suffixé quand il est pris
     * @return void
     */
    public function testRestoreToRoot(): void
    {
        $headers = $this->contributorHeaders($user);
        $parent = $this->createMediaFolder(user: $user, customData: ['name' => 'parent']);
        $folder = $this->createMediaFolder($parent, $user, ['name' => 'photos']);
        $child = $this->createMediaFolder($folder, $user, ['name' => 'été']);
        $this->requestV2(
            'PATCH',
            '/admin/media_folders/' . $folder->getId(),
            body: ['trashed' => true],
            headers: $headers,
        );
        $this->requestV2(
            'PATCH',
            '/admin/media_folders/' . $parent->getId(),
            body: ['trashed' => true],
            headers: $headers,
        );
        $this->createMediaFolder(customData: ['name' => 'Photos']);

        $content = $this->decode(
            $this->requestV2(
                'PATCH',
                '/admin/media_folders/' . $folder->getId(),
                body: ['trashed' => false],
                headers: $headers,
            ),
        );
        $this->assertSame(['photos (2)', []], [$content['name'], $content['folderPath']]);
        $this->em->clear();
        $restoredChild = $this->em->getRepository(MediaFolder::class)->find($child->getId());
        $this->assertSame('/' . $folder->getId() . '/' . $child->getId() . '/', $restoredChild->getTreePath());
        $this->assertFalse($restoredChild->isTrashed());
    }

    /**
     * Restauration accompagnée d'un nom ou d'un parent : l'unicité est contrôlée à la place retrouvée
     * @return void
     */
    public function testRestoreWithNameTaken(): void
    {
        $headers = $this->contributorHeaders($user);
        $folder = $this->createMediaFolder(user: $user, customData: ['name' => 'photos']);
        $target = $this->createMediaFolder(customData: ['name' => 'archives']);
        $this->createMediaFolder($target, customData: ['name' => 'Vacances']);
        $this->createMediaFolder(customData: ['name' => 'Vacances']);
        $path = '/admin/media_folders/' . $folder->getId();
        $this->requestV2('PATCH', $path, body: ['trashed' => true], headers: $headers);

        $content = $this->assertProblem(
            $this->requestV2('PATCH', $path, body: ['trashed' => false, 'name' => 'vacances'], headers: $headers),
            422,
        );
        $this->assertSame(['name'], array_column($content['violations'], 'propertyPath'));
        $content = $this->assertProblem(
            $this->requestV2(
                'PATCH',
                $path,
                body: [
                    'trashed' => false,
                    'name' => 'Vacances',
                    'parent' => '/api/v2/admin/media_folders/' . $target->getId(),
                ],
                headers: $headers,
            ),
            422,
        );
        $this->assertSame(['name'], array_column($content['violations'], 'propertyPath'));

        $content = $this->decode(
            $this->requestV2('PATCH', $path, body: ['trashed' => false, 'name' => 'Été'], headers: $headers),
        );
        $this->assertSame(['Été', false], [$content['name'], $content['trashed']]);
    }

    /**
     * Déplacer ou jeter un dossier exige les droits sur tout son contenu, sauf pour un admin ; If-Match périmé
     * refusé en 412
     * @return void
     */
    public function testRightsAndPrecondition(): void
    {
        $headers = $this->contributorHeaders($user);
        $folder = $this->createMediaFolder(user: $user, customData: ['name' => 'photos']);
        $this->createTitledMedia($folder, $this->createUserContributeur(), 'Plage');
        $this->createMediaFolder($folder, customData: ['name' => 'commun']);
        $other = $this->createMediaFolder($this->createMediaFolder(), $this->createUserContributeur());
        $target = '/api/v2/admin/media_folders/' . $this->createMediaFolder(user: $user)->getId();
        $path = '/admin/media_folders/' . $folder->getId();

        $content = $this->assertProblem(
            $this->requestV2('PATCH', $path, body: ['trashed' => true], headers: $headers),
            403,
        );
        $this->assertSame(
            $this->translator->trans('media.error.folder.forbidden_content', ['count' => 2], 'media'),
            $content['detail'],
        );
        $this->assertProblem($this->requestV2('PATCH', $path, body: ['parent' => $target], headers: $headers), 403);
        $this->assertEquals(
            200,
            $this->requestV2('PATCH', $path, body: ['name' => 'Images'], headers: $headers)->getStatusCode(),
        );
        $content = $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/media_folders/' . $other->getId(),
                body: ['name' => 'x'],
                headers: $headers,
            ),
            403,
        );
        $this->assertSame(
            $this->translator->trans('media.error.folder.forbidden', domain: 'media'),
            $content['detail'],
        );

        $admin = $this->adminHeaders();
        $etag = (string) $this->requestV2('GET', $path, headers: $admin)->headers->get('ETag');
        $this->requestV2('PATCH', $path, body: ['name' => 'Photos'], headers: $admin);
        $this->assertProblem(
            $this->requestV2('PATCH', $path, body: ['trashed' => true], headers: ['HTTP_IF_MATCH' => $etag, ...$admin]),
            412,
        );
        $this->assertEquals(
            200,
            $this->requestV2('PATCH', $path, body: ['trashed' => true], headers: $admin)->getStatusCode(),
        );
    }
}
