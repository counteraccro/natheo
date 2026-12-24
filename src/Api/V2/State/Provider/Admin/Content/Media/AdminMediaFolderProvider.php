<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider d'un dossier de la médiathèque
 */

namespace App\Api\V2\State\Provider\Admin\Content\Media;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Mapper\Admin\Content\Media\AdminMediaFolderMapper;
use App\Api\V2\Output\Admin\Content\Media\AdminMediaFolderPathItem;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Resource\Admin\Content\Media\AdminMediaFolder;
use App\Api\V2\Security\AdminPermissionResolver;
use App\Entity\Admin\Content\Media\MediaFolder;
use App\Service\Api\Admin\Content\Media\ApiAdminMediaFolderService;
use App\Service\Api\Admin\Content\Media\ApiAdminMediaService;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminMediaFolder>
 */
final readonly class AdminMediaFolderProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminMediaFolderService $folderService,
        private ApiAdminMediaService $mediaService,
        private AdminPermissionResolver $permissionResolver,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminMediaFolder
     * @throws NotFoundException
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminMediaFolder
    {
        $folder = $this->find($uriVariables);
        // Dossier désigné par son IRI dans un corps de requête : identité et corbeille, lues par les validateurs
        if ($context['api_denormalize'] ?? false) {
            $resource = new AdminMediaFolder();
            $resource->id = (int) $folder->getId();
            $resource->trashed = $folder->isTrashed();
            return $resource;
        }
        return $this->map($folder);
    }

    /**
     * Dossier de l'adresse, partagé avec les processors
     * @param array $uriVariables
     * @return MediaFolder
     * @throws NotFoundException
     */
    public function find(array $uriVariables): MediaFolder
    {
        return $this->folderService->find((int) ($uriVariables['id'] ?? 0)) ??
            throw new NotFoundException($this->translator->trans('media.error.folder_not_found', domain: 'media'));
    }

    /**
     * Ressource d'un dossier, partagée avec les processors
     * @param MediaFolder $folder
     * @return AdminMediaFolder
     */
    public function map(MediaFolder $folder): AdminMediaFolder
    {
        $treePath = (string) $folder->getParent()?->getTreePath();
        $folderPath = $this->mediaService->resolveFolderPaths([$treePath])[$treePath];
        $user = $folder->getUser();
        return (new AdminMediaFolderMapper())->map(
            $folder,
            array_map(fn(array $item) => new AdminMediaFolderPathItem($item['id'], $item['name']), $folderPath),
            $this->folderService->findStats($folder),
            $this->folderService->findPreviewUrls([(int) $folder->getId()])[(int) $folder->getId()] ?? [],
            $user === null ? null : new AdminAuthor((int) $user->getId(), (string) $user->getLogin()),
            $this->permissionResolver->forContent($folder),
        );
    }
}
