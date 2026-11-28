<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture et écriture de la médiathèque par l'API d'administration
 */

namespace App\Service\Api\Admin\Content;

use App\Api\V2\Exception\ConflictException;
use App\Api\V2\Exception\PayloadTooLargeException;
use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\Content\Media\Media;
use App\Entity\Admin\Content\Media\MediaFolder;
use App\Entity\Admin\Content\Media\MediaTranslation;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Content\Media\MediaType;
use App\Enum\Admin\Content\Media\MediaUsageType;
use App\Repository\Admin\Content\Media\MediaFolderRepository;
use App\Populate\Admin\Content\Media\MediaPopulate;
use App\Repository\Admin\Content\Media\MediaRepository;
use App\Service\Api\AppApiService;
use App\Service\Global\Media\MediaFileException;
use App\Service\Global\Media\MediaStorage;
use App\Service\Global\Media\MediaUrlBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use League\Flysystem\FilesystemException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Contracts\Service\Attribute\Required;

class ApiAdminMediaService extends AppApiService
{
    /**
     * Poids maximal des fichiers d'une archive, en octets
     * @var int
     */
    public const int ARCHIVE_MAX_SIZE = 1024 ** 3;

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
     * Page de la collection d'administration (voir MediaRepository::getAdminCollection())
     * @param AdminCollectionQuery $query
     * @param int|null $folderId
     * @param MediaType|null $type
     * @param bool $trash
     * @param bool $missingAlt
     * @return Paginator
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getCollection(
        AdminCollectionQuery $query,
        ?int $folderId,
        ?MediaType $type,
        bool $trash,
        bool $missingAlt,
    ): Paginator {
        return $this->getMediaRepository()->getAdminCollection(
            $query,
            $this->getContentLocale(),
            $this->getDefaultLocale(),
            $folderId,
            $type,
            $trash,
            $missingAlt,
        );
    }

    /**
     * @param int $id
     * @return Media|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function find(int $id): ?Media
    {
        return $this->getMediaRepository()->find($id);
    }

    /**
     * @param int $id
     * @return MediaFolder|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findFolder(int $id): ?MediaFolder
    {
        return $this->getMediaFolderRepository()->find($id);
    }

    /**
     * Range le fichier envoyé et crée son média, titré dans la langue par défaut du site
     * @param UploadedFile $file
     * @param MediaFolder|null $folder dossier, racine si null
     * @param User|null $user auteur
     * @param string|null $title titre, nom du fichier si vide
     * @param bool $allowDuplicate ajoute le fichier même si un média identique existe hors de la corbeille
     * @param array{width?: int|null, height?: int|null, duration?: int|null} $videoMetadata lues par le navigateur
     * @param UploadedFile|null $cover couverture d'une vidéo
     * @return Media
     * @throws ConflictException si un média identique existe et que $allowDuplicate est faux
     * @throws ContainerExceptionInterface
     * @throws FilesystemException
     * @throws MediaFileException
     * @throws NotFoundExceptionInterface
     */
    public function create(
        UploadedFile $file,
        ?MediaFolder $folder,
        ?User $user,
        ?string $title,
        bool $allowDuplicate = false,
        array $videoMetadata = [],
        ?UploadedFile $cover = null,
    ): Media {
        $duplicate = $allowDuplicate ? null : $this->findDuplicate((string) hash_file('sha256', $file->getPathname()));
        if ($duplicate !== null) {
            throw new ConflictException(
                $this->getTranslator()->trans('media.error.duplicate', domain: 'media'),
                $this->getRouter()->generate('admin_media_get', ['id' => $duplicate->getId()]),
            );
        }

        $name = $file->getClientOriginalName();
        $stored = $this->mediaStorage->store($file->getPathname(), $name);
        try {
            $media = MediaPopulate::fromStoredFile(new Media(), $stored, $name)
                ->setMediaFolder($folder)
                ->setUser($user);
            if ($media->getType() === MediaType::VIDEO) {
                $media
                    ->setWidth($videoMetadata['width'] ?? null)
                    ->setHeight($videoMetadata['height'] ?? null)
                    ->setDuration($videoMetadata['duration'] ?? null);
                if ($cover !== null) {
                    $this->mediaStorage->storeCover($stored->key, $cover->getPathname());
                    $media->setHasThumbnail(true);
                }
            }
            $title = trim((string) $title);
            $media->addMediaTranslation(
                (new MediaTranslation())
                    ->setLocale($this->getDefaultLocale())
                    ->setTitle(mb_substr($title === '' ? $name : $title, 0, 255)),
            );
            $this->getEntityManager()->persist($media);
            $this->getEntityManager()->flush();
        } catch (\Throwable $exception) {
            $this->mediaStorage->delete($stored->key);
            throw $exception;
        }
        return $media;
    }

    /**
     * Remplace le titre et le texte alternatif des langues données
     * @param Media $media
     * @param array<string, array{title: string|null, alt: string|null}> $translations par langue
     * @return void
     * @throws ConflictException si le média est à la corbeille
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function updateTranslations(Media $media, array $translations): void
    {
        $this->denyIfTrashed($media);
        foreach ($translations as $locale => $values) {
            $translation = $media
                ->getMediaTranslations()
                ->findFirst(fn(int|string $key, MediaTranslation $t) => $t->getLocale() === $locale);
            if ($translation === null) {
                $translation = (new MediaTranslation())->setLocale($locale);
                $media->addMediaTranslation($translation);
            }
            $translation
                ->setTitle($this->clean($values['title']))
                ->setAlt($values['alt'] === null ? null : trim($values['alt']));
        }
        $media->setUpdateAt(new \DateTime());
        $this->getEntityManager()->flush();
    }

    /**
     * Range le média dans un dossier, à la racine si null
     * @param Media $media
     * @param MediaFolder|null $folder
     * @return void
     * @throws ConflictException si le média est à la corbeille
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function move(Media $media, ?MediaFolder $folder): void
    {
        $this->denyIfTrashed($media);
        $media->setMediaFolder($folder)->setUpdateAt(new \DateTime());
        $this->getEntityManager()->flush();
    }

    /**
     * Remplace la couverture d'une vidéo, réencodée en WebP
     * @param Media $media
     * @param UploadedFile $cover
     * @return void
     * @throws ConflictException si le média n'est pas une vidéo ou s'il est à la corbeille
     * @throws ContainerExceptionInterface
     * @throws FilesystemException
     * @throws MediaFileException
     * @throws NotFoundExceptionInterface
     */
    public function replaceCover(Media $media, UploadedFile $cover): void
    {
        $this->denyIfTrashed($media);
        if ($media->getType() !== MediaType::VIDEO) {
            throw new ConflictException($this->getTranslator()->trans('media.error.cover.not_video', domain: 'media'));
        }
        $this->mediaStorage->storeCover((string) $media->getPath(), $cover->getPathname());
        $media->setHasThumbnail(true)->setUpdateAt(new \DateTime());
        $this->getEntityManager()->flush();
    }

    /**
     * Met le média à la corbeille, son fichier passe dans le stockage non servi
     * @param Media $media
     * @return void
     * @throws ContainerExceptionInterface
     * @throws FilesystemException
     * @throws NotFoundExceptionInterface
     */
    public function trash(Media $media): void
    {
        if ($media->isTrashed()) {
            return;
        }
        $this->mediaStorage->trash((string) $media->getPath());
        try {
            $media->setTrashedAt(new \DateTime())->setTrashRoot(true);
            $this->getEntityManager()->flush();
        } catch (\Throwable $exception) {
            $this->mediaStorage->restore((string) $media->getPath());
            throw $exception;
        }
    }

    /**
     * Restaure un média mis à la corbeille lui-même. Il revient à la racine si son dossier est encore à la corbeille
     * @param Media $media
     * @return void
     * @throws ConflictException si le média a été jeté avec son dossier
     * @throws ContainerExceptionInterface
     * @throws FilesystemException
     * @throws NotFoundExceptionInterface
     */
    public function restore(Media $media): void
    {
        if (!$media->isTrashed()) {
            return;
        }
        if (!$media->isTrashRoot()) {
            throw new ConflictException(
                $this->getTranslator()->trans('media.error.restore_in_folder', domain: 'media'),
            );
        }
        $this->mediaStorage->restore((string) $media->getPath());
        try {
            if ($media->getMediaFolder()?->isTrashed()) {
                $media->setMediaFolder(null);
            }
            $media->setTrashedAt(null)->setTrashRoot(false);
            $this->getEntityManager()->flush();
        } catch (\Throwable $exception) {
            $this->mediaStorage->trash((string) $media->getPath());
            throw $exception;
        }
    }

    /**
     * Supprime définitivement un média mis à la corbeille et qui n'est plus utilisé, avec son fichier
     * @param Media $media
     * @return void
     * @throws ConflictException si le média n'est pas à la corbeille ou s'il est utilisé
     * @throws ContainerExceptionInterface
     * @throws FilesystemException
     * @throws NotFoundExceptionInterface
     */
    public function delete(Media $media): void
    {
        if (!$media->isTrashRoot()) {
            throw new ConflictException(
                $this->getTranslator()->trans('media.error.delete_not_trashed', domain: 'media'),
            );
        }
        $count = $this->countUsages($media);
        if ($count > 0) {
            throw new ConflictException(
                $this->getTranslator()->trans('media.error.delete_used', ['count' => $count], 'media'),
            );
        }
        $key = (string) $media->getPath();
        $this->getEntityManager()->remove($media);
        $this->getEntityManager()->flush();
        $this->mediaStorage->delete($key);
    }

    /**
     * Archive ZIP des médias et des dossiers choisis, sans compression. Les dossiers gardent leur arborescence,
     * la corbeille est exclue et un nom déjà pris reçoit un suffixe
     * @param Media[] $medias
     * @param MediaFolder[] $folders
     * @return string chemin du fichier temporaire de l'archive, à supprimer après l'envoi
     * @throws PayloadTooLargeException au-delà de ARCHIVE_MAX_SIZE
     * @throws ContainerExceptionInterface
     * @throws FilesystemException
     * @throws NotFoundExceptionInterface
     */
    public function buildArchive(array $medias, array $folders): string
    {
        $taken = [];
        $directories = [];
        $files = [];
        foreach ($medias as $media) {
            if (!$media->isTrashed()) {
                $files[] = [
                    $this->uniqueName((string) $media->getName(), $taken),
                    $media->getPath(),
                    $media->getSize(),
                ];
            }
        }
        foreach ($folders as $folder) {
            if ($folder->isTrashed()) {
                continue;
            }
            $paths = [];
            foreach ($this->getMediaFolderRepository()->findSubtree($folder) as $row) {
                $parentId = $this->parentIdOf($row['treePath']);
                $paths[$row['id']] =
                    $row['id'] === $folder->getId() || !isset($paths[$parentId])
                        ? $this->uniqueName($row['name'], $taken)
                        : $this->uniqueName($paths[$parentId] . '/' . $row['name'], $taken);
                $directories[] = $paths[$row['id']];
            }
            foreach ($this->getMediaRepository()->findFilesInFolders(array_keys($paths)) as $row) {
                $name = $this->uniqueName($paths[$row['folderId']] . '/' . $row['name'], $taken);
                $files[] = [$name, $row['path'], $row['size']];
            }
        }

        if (array_sum(array_column($files, 2)) > self::ARCHIVE_MAX_SIZE) {
            throw new PayloadTooLargeException(
                $this->getTranslator()->trans('media.error.archive_too_large', domain: 'media'),
            );
        }
        return $this->writeArchive($directories, $files);
    }

    /**
     * Média hors corbeille dont le fichier envoyé avait la même empreinte
     * @param string $hash SHA-256
     * @return Media|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findDuplicate(string $hash): ?Media
    {
        return $this->getMediaRepository()->findOneBy(['hash' => $hash, 'trashedAt' => null], ['id' => 'ASC']);
    }

    /**
     * Usages d'un média, titre dans la langue de contenu
     * @param Media $media
     * @return list<array{type: MediaUsageType, id: int, title: string|null}>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findUsages(Media $media): array
    {
        return $this->getMediaRepository()->findUsages($media, $this->getContentLocale(), $this->getDefaultLocale());
    }

    /**
     * @param Media $media
     * @return int
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function countUsages(Media $media): int
    {
        return $this->getMediaRepository()->countUsages($media);
    }

    /**
     * Chemin de chaque chemin d'identifiants demandé, de la racine au dossier, en une requête
     * @param string[] $treePaths chemins d'identifiants (/3/7/)
     * @return array<string, list<array{id: int, name: string}>> chemin des dossiers indexé par chemin d'identifiants
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function resolveFolderPaths(array $treePaths): array
    {
        $idsByPath = [];
        foreach (array_unique($treePaths) as $treePath) {
            $idsByPath[$treePath] = array_values(
                array_map('intval', array_filter(explode('/', $treePath), 'is_numeric')),
            );
        }
        $names = $this->getMediaFolderRepository()->findNamesByIds(array_merge([], ...array_values($idsByPath)));

        return array_map(
            fn(array $ids) => array_map(fn(int $id) => ['id' => $id, 'name' => (string) ($names[$id] ?? '')], $ids),
            $idsByPath,
        );
    }

    /**
     * URL publique du fichier, null quand il est à la corbeille (non servie)
     * @param Media $media
     * @return string|null
     */
    public function getUrl(Media $media): ?string
    {
        return $media->isTrashed() ? null : $this->urlBuilder->url((string) $media->getPath());
    }

    /**
     * URL de la miniature ou de la couverture, null sans miniature ou à la corbeille
     * @param Media $media
     * @return string|null
     */
    public function getThumbnailUrl(Media $media): ?string
    {
        return $media->isTrashed() || !$media->hasThumbnail()
            ? null
            : $this->urlBuilder->thumbnailUrl((string) $media->getPath());
    }

    /**
     * @param Media $media
     * @return void
     * @throws ConflictException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function denyIfTrashed(Media $media): void
    {
        if ($media->isTrashed()) {
            throw new ConflictException($this->getTranslator()->trans('media.error.trashed', domain: 'media'));
        }
    }

    /**
     * Écrit l'archive dans un fichier temporaire, chaque fichier étant copié du stockage le temps de l'ajouter
     * @param string[] $directories
     * @param array<int, array{0: string, 1: string, 2: int}> $files chemin dans l'archive, clé, poids
     * @return string
     * @throws FilesystemException
     */
    private function writeArchive(array $directories, array $files): string
    {
        $archivePath = (string) tempnam(sys_get_temp_dir(), 'media-archive');
        $copies = [];
        $zip = new \ZipArchive();
        $zip->open($archivePath, \ZipArchive::OVERWRITE);
        try {
            foreach ($directories as $directory) {
                $zip->addEmptyDir($directory);
            }
            foreach ($files as [$name, $key]) {
                $copy = (string) tempnam(sys_get_temp_dir(), 'media-copy');
                $copies[] = $copy;
                $this->mediaStorage->copyToLocal($key, $copy);
                $zip->addFile($copy, $name);
                $zip->setCompressionName($name, \ZipArchive::CM_STORE);
            }
            $zip->close();
        } finally {
            foreach ($copies as $copy) {
                @unlink($copy);
            }
        }
        return $archivePath;
    }

    /**
     * Chemin libre dans l'archive : « nom (2).ext » quand le chemin est déjà pris, sans tenir compte de la casse
     * @param string $path
     * @param array<string, true> $taken chemins déjà pris, complété
     * @return string
     */
    private function uniqueName(string $path, array &$taken): string
    {
        $candidate = $path;
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $base = $extension === '' ? $path : substr($path, 0, -strlen($extension) - 1);
        for ($i = 2; isset($taken[mb_strtolower($candidate)]); $i++) {
            $candidate = $base . ' (' . $i . ')' . ($extension === '' ? '' : '.' . $extension);
        }
        $taken[mb_strtolower($candidate)] = true;
        return $candidate;
    }

    /**
     * Identifiant du parent lu dans un chemin d'identifiants (/3/7/ → 3), 0 à la racine
     * @param string $treePath
     * @return int
     */
    private function parentIdOf(string $treePath): int
    {
        $ids = array_values(array_filter(explode('/', $treePath), 'is_numeric'));
        return count($ids) > 1 ? (int) $ids[count($ids) - 2] : 0;
    }

    /**
     * Texte sans espaces autour, null s'il est vide
     * @param string|null $value
     * @return string|null
     */
    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : mb_substr($value, 0, 255);
    }

    /**
     * Totaux de la médiathèque : médias hors corbeille, leur poids et éléments à la racine de la corbeille
     * @return array{mediaCount: int, size: int, trashCount: int}
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getLibraryTotals(): array
    {
        $totals = $this->getMediaRepository()->getLibraryTotals();
        return [
            'mediaCount' => $totals['count'],
            'size' => $totals['size'],
            'trashCount' =>
                $this->getMediaRepository()->countTrashRoots() + $this->getMediaFolderRepository()->countTrashRoots(),
        ];
    }

    /**
     * Langues du site, dans l'ordre de app.supported_locales
     * @return string[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getLocales(): array
    {
        return $this->getSupportedLocales();
    }

    /**
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getDefaultLocale(): string
    {
        return $this->getOptionSystemService()->getDefaultLanguage();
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

    /**
     * @return MediaFolderRepository
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getMediaFolderRepository(): MediaFolderRepository
    {
        /** @var MediaFolderRepository $repository */
        $repository = $this->getRepository(MediaFolder::class);
        return $repository;
    }
}
