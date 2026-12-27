<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de DELETE /admin/medias/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Media;

use App\Entity\Admin\Content\Media\Media;
use App\Service\Global\Media\MediaStorage;
use App\Service\Global\Media\MediaUrlBuilder;

class AdminMediaDeleteTest extends AdminMediaTestCase
{
    /**
     * Un média à la corbeille et inutilisé est effacé avec son fichier, journal en delete
     * @return void
     */
    public function testDelete(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $media = $this->createTitledMedia(null, $user, 'Plage');
        $storage = $this->container->get(MediaStorage::class);
        $storage->trash($media->getPath());
        $media->setTrashedAt(new \DateTimeImmutable())->setTrashRoot(true);
        $this->em->flush();
        $id = $media->getId();
        $key = $media->getPath();

        $response = $this->requestV2('DELETE', '/admin/medias/' . $id, headers: $headers);
        $this->assertEquals(204, $response->getStatusCode());
        $this->em->clear();
        $this->assertNull($this->em->getRepository(Media::class)->find($id));
        $this->assertFalse($storage->isTrashed($key));
        $this->assertFalse($storage->hasThumbnail($key));
        $this->assertSame([['delete', (string) $id, 'Plage']], $this->logs());
    }

    /**
     * Refusé hors de la corbeille, pour un média utilisé (409) et quand la suppression est désactivée (403)
     * @return void
     */
    public function testRefused(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $kept = $this->createTitledMedia(null, $user, 'Gardé');
        $used = $this->createTitledMedia(null, $user, 'Utilisé', [
            'trashedAt' => new \DateTimeImmutable(),
            'trashRoot' => true,
        ]);
        $this->createPage(
            customData: [
                'headerImg' => $this->container->get(MediaUrlBuilder::class)->url($used->getPath()),
            ],
        );

        $content = $this->assertProblem(
            $this->requestV2('DELETE', '/admin/medias/' . $kept->getId(), headers: $headers),
            409,
        );
        $this->assertSame(
            $this->translator->trans('media.error.delete_not_trashed', domain: 'media'),
            $content['detail'],
        );
        $content = $this->assertProblem(
            $this->requestV2('DELETE', '/admin/medias/' . $used->getId(), headers: $headers),
            409,
        );
        $this->assertSame(
            $this->translator->trans('media.error.delete_used', ['count' => 1], 'media'),
            $content['detail'],
        );

        $this->setAllowDelete(false);
        $this->assertProblem(
            $this->requestV2('DELETE', '/admin/medias/' . $used->getId(), headers: $this->adminHeaders()),
            403,
        );
        $this->assertSame([], $this->logs());
    }

    /**
     * Une image présente dans un carrousel n'est pas supprimée
     * @return void
     */
    public function testUsedByCarousel(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $media = $this->createTitledMedia(null, $user, 'Plage', [
            'trashedAt' => new \DateTimeImmutable(),
            'trashRoot' => true,
        ]);
        $this->createCarousel($user, 'Accueil', [$media]);

        $this->assertProblem($this->requestV2('DELETE', '/admin/medias/' . $media->getId(), headers: $headers), 409);
    }

    /**
     * Le média d'un autre n'est supprimé que par un admin
     * @return void
     */
    public function testRights(): void
    {
        $this->setAllowDelete(true);
        $media = $this->createTitledMedia(null, $this->createUserContributeur(), 'Plage', [
            'trashedAt' => new \DateTimeImmutable(),
            'trashRoot' => true,
        ]);
        $path = '/admin/medias/' . $media->getId();

        $this->assertProblem($this->requestV2('DELETE', $path, headers: $this->contributorHeaders()), 403);
        $this->assertEquals(204, $this->requestV2('DELETE', $path, headers: $this->adminHeaders())->getStatusCode());
    }
}
