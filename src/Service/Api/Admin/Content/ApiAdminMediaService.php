<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture et écriture de la médiathèque par l'API d'administration
 */

namespace App\Service\Api\Admin\Content;

use App\Api\V2\Exception\ConflictException;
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
