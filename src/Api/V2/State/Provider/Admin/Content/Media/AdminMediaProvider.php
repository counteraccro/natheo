<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider d'un média de l'administration
 */

namespace App\Api\V2\State\Provider\Admin\Content\Media;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Mapper\Admin\Content\Media\AdminMediaMapper;
use App\Api\V2\Output\Admin\Content\Media\AdminMediaFolderPathItem;
use App\Api\V2\Resource\Admin\Content\Media\AdminMedia;
use App\Api\V2\Security\AdminPermissionResolver;
use App\Entity\Admin\Content\Media\Media;
use App\Service\Api\Admin\Content\Media\ApiAdminMediaService;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminMedia>
 */
final readonly class AdminMediaProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminMediaService $mediaService,
        private AdminPermissionResolver $permissionResolver,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminMedia
     * @throws NotFoundException
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminMedia
    {
        $media = $this->find($uriVariables);
        // Média désigné par son IRI dans un corps de requête
        if ($context['api_denormalize'] ?? false) {
            $resource = new AdminMedia();
            $resource->id = (int) $media->getId();
            $resource->type = (string) $media->getType()?->getSlug();
            $resource->trashed = $media->isTrashed();
            return $resource;
        }
        return $this->map($media);
    }

    /**
     * Média de l'adresse, partagé avec les processors
     * @param array $uriVariables
     * @return Media
     * @throws NotFoundException
     */
    public function find(array $uriVariables): Media
    {
        return $this->mediaService->find((int) ($uriVariables['id'] ?? 0)) ??
            throw new NotFoundException($this->translator->trans('media.error.not_found', domain: 'media'));
    }

    /**
     * Ressource complète d'un média, partagée avec les processors
     * @param Media $media
     * @return AdminMedia
     */
    public function map(Media $media): AdminMedia
    {
        $mapper = new AdminMediaMapper(
            $this->mediaService->getLocales(),
            $this->mediaService->getContentLocale(),
            $this->mediaService->getDefaultLocale(),
        );
        $treePath = (string) $media->getMediaFolder()?->getTreePath();
        $folderPath = $this->mediaService->resolveFolderPaths([$treePath])[$treePath];

        return $mapper->map(
            $media,
            array_map(fn(array $item) => new AdminMediaFolderPathItem($item['id'], $item['name']), $folderPath),
            $this->mediaService->getUrl($media),
            $this->mediaService->getThumbnailUrl($media),
            $this->mediaService->getMediumUrl($media),
            $this->mediaService->countUsages($media),
            $this->permissionResolver->forContent($media),
        );
    }
}
