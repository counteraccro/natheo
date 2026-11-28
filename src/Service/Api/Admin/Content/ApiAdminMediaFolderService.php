<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture et écriture des dossiers de la médiathèque par l'API d'administration
 */

namespace App\Service\Api\Admin\Content;

use App\Api\V2\Exception\ConflictException;
use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\Content\Media\Media;
use App\Entity\Admin\Content\Media\MediaFolder;
use App\Entity\Admin\System\User;
use App\Repository\Admin\Content\Media\MediaFolderRepository;
use App\Repository\Admin\Content\Media\MediaRepository;
use App\Service\Api\AppApiService;
use App\Service\Global\Media\MediaStorage;
use App\Service\Global\Media\MediaUrlBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use League\Flysystem\FilesystemException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Service\Attribute\Required;

class ApiAdminMediaFolderService extends AppApiService
{
    /**
     * Longueur maximale d'un nom de dossier
     * @var int
     */
    public const int NAME_MAX_LENGTH = 150;

    private MediaStorage $mediaStorage;

    private MediaUrlBuilder $urlBuilder;

    /**
     * @param MediaStorage $mediaStorage
     * @param MediaUrlBuilder $urlBuilder
     * @return void
     */
    #[Required]
    public function setMediaServices(MediaStorage $mediaStorage, MediaUrlBuilder $urlBuilder): void
    {
        $this->mediaStorage = $mediaStorage;
        $this->urlBuilder = $urlBuilder;
    }

    /**
     * Page de la collection d'administration (voir MediaFolderRepository::getAdminCollection())
     * @param AdminCollectionQuery $query
     * @param int|null $parentId
     * @param bool $trash
     * @return Paginator
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getCollection(AdminCollectionQuery $query, ?int $parentId, bool $trash): Paginator
    {
        return $this->getFolderRepository()->getAdminCollection($query, $parentId, $trash);
    }

    /**
     * Tous les dossiers hors corbeille (voir MediaFolderRepository::getAdminTree())
     * @return list<array<string|int, mixed>>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getTree(): array
    {
        return $this->getFolderRepository()->getAdminTree();
    }

    /**
     * @param int $id
     * @return MediaFolder|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function find(int $id): ?MediaFolder
    {
        return $this->getFolderRepository()->find($id);
    }

    /**
     * @param MediaFolder $folder
     * @return array{mediaCount: int, size: int, folderCount: int}
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findStats(MediaFolder $folder): array
    {
        return $this->getFolderRepository()->findStats($folder);
    }

    /**
     * Miniatures des derniers médias du sous-arbre de chaque dossier demandé
     * @param int[] $folderIds
     * @return array<int, string[]> URL indexées par identifiant de dossier
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findPreviewUrls(array $folderIds): array
    {
        return array_map(
            fn(array $keys) => array_map(fn(string $key) => $this->urlBuilder->thumbnailUrl($key), $keys),
            $this->getFolderRepository()->findPreviewKeys($folderIds),
        );
    }

    /**
     * @param string $name
     * @param MediaFolder|null $parent racine si null
     * @param User|null $user propriétaire
     * @return MediaFolder
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function create(string $name, ?MediaFolder $parent, ?User $user): MediaFolder
    {
        $folder = (new MediaFolder())->setName(trim($name))->setParent($parent)->setUser($user);
        $this->getEntityManager()->persist($folder);
        $this->getEntityManager()->flush();
        $folder->setTreePath($folder->buildTreePath());
        $this->getEntityManager()->flush();
        return $folder;
    }

    /**
     * @param MediaFolder $folder
     * @param string $name
     * @return void
     * @throws ConflictException si le dossier est à la corbeille
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function rename(MediaFolder $folder, string $name): void
    {
        $this->denyIfTrashed($folder);
        $folder->setName(trim($name))->setUpdateAt(new \DateTime());
        $this->getEntityManager()->flush();
    }

    /**
     * Range le dossier et son sous-arbre dans un autre dossier, à la racine si null
     * @param MediaFolder $folder
     * @param MediaFolder|null $parent ni le dossier ni l'un de ses descendants
     * @return void
     * @throws ConflictException si le dossier est à la corbeille
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function move(MediaFolder $folder, ?MediaFolder $parent): void
    {
        $this->denyIfTrashed($folder);
        $folder->setParent($parent)->setUpdateAt(new \DateTime());
        $this->getEntityManager()->flush();
        $this->rebuildTreePath($folder);
    }

    /**
     * Met le dossier à la corbeille avec ses sous-dossiers et leurs médias, à la même date ; les fichiers passent
     * dans le stockage non servi
     * @param MediaFolder $folder
     * @return void
     * @throws ContainerExceptionInterface
     * @throws FilesystemException
     * @throws NotFoundExceptionInterface
     * @throws \Throwable
     */
    public function trash(MediaFolder $folder): void
    {
        if ($folder->isTrashed()) {
            return;
        }
        $ids = $this->getFolderRepository()->findSubtreeIds($folder, null);
        $keys = $this->getMediaRepository()->findKeysInFolders($ids, null);
        $now = $this->now();

        $this->transferFiles($keys, true, function () use ($folder, $ids, $now): void {
            $this->getMediaRepository()->setTrashedAtInFolders($ids, null, $now);
            $this->getFolderRepository()->setTrashedAt($ids, $now);
            $folder->setTrashedAt($now)->setTrashRoot(true);
            $this->getEntityManager()->flush();
        });
    }

    /**
     * Restaure un dossier jeté lui-même, avec ce qui a été jeté avec lui. Il revient à la racine si son parent est
     * encore à la corbeille, et prend le nom « nom (2) » quand le sien est pris
     * @param MediaFolder $folder
     * @return void
     * @throws ConflictException si le dossier a été jeté avec son parent
     * @throws ContainerExceptionInterface
     * @throws FilesystemException
     * @throws NotFoundExceptionInterface
     * @throws \Throwable
     */
    public function restore(MediaFolder $folder): void
    {
        $trashedAt = $folder->getTrashedAt();
        if ($trashedAt === null) {
            return;
        }
        if (!$folder->isTrashRoot()) {
            throw new ConflictException(
                $this->getTranslator()->trans('media.error.folder.restore_in_parent', domain: 'media'),
            );
        }
        $ids = $this->getFolderRepository()->findSubtreeIds($folder, $trashedAt);
        $keys = $this->getMediaRepository()->findKeysInFolders($ids, $trashedAt);
        $toRoot = $folder->getParent()?->isTrashed() === true;

        $this->transferFiles($keys, false, function () use ($folder, $ids, $trashedAt, $toRoot): void {
            $this->getMediaRepository()->setTrashedAtInFolders($ids, $trashedAt, null);
            $this->getFolderRepository()->setTrashedAt($ids, null);
            if ($toRoot) {
                $folder->setParent(null);
            }
            $folder
                ->setTrashedAt(null)
                ->setTrashRoot(false)
                ->setName($this->freeName((string) $folder->getName(), $folder));
            $this->getEntityManager()->flush();
        });
        if ($toRoot) {
            $this->rebuildTreePath($folder);
        }
    }

    /**
     * Supprime définitivement un dossier jeté lui-même, avec ce qui a été jeté avec lui et leurs fichiers. Ce qui a
     * été jeté à part dans son sous-arbre reste à la corbeille, rangé à la racine
     * @param MediaFolder $folder
     * @return void
     * @throws ConflictException si le dossier n'est pas jeté lui-même ou si l'un de ses médias est utilisé
     * @throws ContainerExceptionInterface
     * @throws FilesystemException
     * @throws NotFoundExceptionInterface
     * @throws \Throwable
     */
    public function delete(MediaFolder $folder): void
    {
        $trashedAt = $folder->getTrashedAt();
        if ($trashedAt === null || !$folder->isTrashRoot()) {
            throw new ConflictException(
                $this->getTranslator()->trans('media.error.folder.delete_not_trashed', domain: 'media'),
            );
        }
        $ids = $this->getFolderRepository()->findSubtreeIds($folder, $trashedAt);
        $used = $this->getMediaRepository()->countUsedInFolders($ids, $trashedAt);
        if ($used > 0) {
            throw new ConflictException(
                $this->getTranslator()->trans('media.error.folder.delete_used', ['count' => $used], 'media'),
            );
        }
        $keys = $this->getMediaRepository()->findKeysInFolders($ids, $trashedAt);

        $connection = $this->getEntityManager()->getConnection();
        $connection->beginTransaction();
        try {
            $this->getMediaRepository()->deleteInFolders($ids, $trashedAt);
            $this->getMediaRepository()->moveToRoot($ids);
            foreach ($this->getFolderRepository()->findTrashRootsIn($ids) as $orphan) {
                $orphan->setParent(null);
                $this->getEntityManager()->flush();
                $this->rebuildTreePath($orphan);
            }
            $this->getFolderRepository()->deleteByIds($ids);
            $connection->commit();
        } catch (\Throwable $exception) {
            $connection->rollBack();
            throw $exception;
        }
        $this->getEntityManager()->detach($folder);
        foreach ($keys as $key) {
            $this->mediaStorage->delete($key);
        }
    }

    /**
     * Nombre de dossiers et de médias du sous-arbre qui n'appartiennent pas à l'utilisateur : ceux hors corbeille
     * d'un dossier hors corbeille, ceux jetés avec lui d'un dossier à la corbeille
     * @param MediaFolder $folder
     * @param int $userId
     * @return int
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function countNotOwnedInSubtree(MediaFolder $folder, int $userId): int
    {
        $trashedAt = $folder->isTrashRoot() ? $folder->getTrashedAt() : null;
        $ids = $this->getFolderRepository()->findSubtreeIds($folder, $trashedAt);
        return $this->getFolderRepository()->countNotOwnedBy($ids, $userId) +
            $this->getMediaRepository()->countNotOwnedInFolders($ids, $trashedAt, $userId);
    }

    /**
     * @param string $name
     * @param int|null $parentId racine si null
     * @param int|null $excludedId
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function isNameTaken(string $name, ?int $parentId, ?int $excludedId = null): bool
    {
        return $this->getFolderRepository()->isNameTaken(trim($name), $parentId, $excludedId);
    }

    /**
     * Vrai quand $candidate est $folder ou l'un de ses descendants
     * @param MediaFolder $folder
     * @param MediaFolder $candidate
     * @return bool
     */
    public function isInSubtree(MediaFolder $folder, MediaFolder $candidate): bool
    {
        return str_starts_with($candidate->getTreePath(), $folder->getTreePath());
    }

    /**
     * Déplace les fichiers entre le stockage servi et la corbeille puis écrit en base, fichiers remis en place si
     * l'écriture échoue
     * @param string[] $keys
     * @param bool $toTrash
     * @param callable(): void $write
     * @return void
     * @throws FilesystemException
     * @throws \Throwable
     */
    private function transferFiles(array $keys, bool $toTrash, callable $write): void
    {
        $moved = [];
        $connection = $this->getEntityManager()->getConnection();
        try {
            foreach ($keys as $key) {
                $toTrash ? $this->mediaStorage->trash($key) : $this->mediaStorage->restore($key);
                $moved[] = $key;
            }
            $connection->beginTransaction();
            try {
                $write();
                $connection->commit();
            } catch (\Throwable $exception) {
                $connection->rollBack();
                throw $exception;
            }
        } catch (\Throwable $exception) {
            foreach ($moved as $key) {
                $toTrash ? $this->mediaStorage->restore($key) : $this->mediaStorage->trash($key);
            }
            throw $exception;
        }
    }

    /**
     * Recalcule le chemin d'identifiants du dossier et de son sous-arbre après un changement de parent
     * @param MediaFolder $folder
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function rebuildTreePath(MediaFolder $folder): void
    {
        $oldPrefix = $folder->getTreePath();
        $newPrefix = $folder->buildTreePath();
        if ($oldPrefix === $newPrefix) {
            return;
        }
        $this->getFolderRepository()->replaceTreePathPrefix($oldPrefix, $newPrefix);
        $this->getEntityManager()->refresh($folder);
    }

    /**
     * Nom libre parmi les dossiers hors corbeille du parent : « nom (2) », « nom (3) »… quand il est pris
     * @param string $name
     * @param MediaFolder $folder
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function freeName(string $name, MediaFolder $folder): string
    {
        $parentId = $folder->getParent()?->getId();
        $candidate = $name;
        for ($i = 2; $this->isNameTaken($candidate, $parentId, $folder->getId()); $i++) {
            $suffix = ' (' . $i . ')';
            $candidate = mb_substr($name, 0, self::NAME_MAX_LENGTH - mb_strlen($suffix)) . $suffix;
        }
        return $candidate;
    }

    /**
     * @param MediaFolder $folder
     * @return void
     * @throws ConflictException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function denyIfTrashed(MediaFolder $folder): void
    {
        if ($folder->isTrashed()) {
            throw new ConflictException($this->getTranslator()->trans('media.error.folder.trashed', domain: 'media'));
        }
    }

    /**
     * Date de corbeille à la seconde, comme en base, pour retrouver ce qui a été jeté ensemble
     * @return \DateTime
     */
    private function now(): \DateTime
    {
        return new \DateTime(date('Y-m-d H:i:s'));
    }

    /**
     * @return MediaFolderRepository
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getFolderRepository(): MediaFolderRepository
    {
        /** @var MediaFolderRepository $repository */
        $repository = $this->getRepository(MediaFolder::class);
        return $repository;
    }

    /**
     * @return MediaRepository
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getMediaRepository(): MediaRepository
    {
        /** @var MediaRepository $repository */
        $repository = $this->getRepository(Media::class);
        return $repository;
    }
}
