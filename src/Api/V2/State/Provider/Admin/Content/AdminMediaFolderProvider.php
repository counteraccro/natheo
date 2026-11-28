<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider d'un dossier de la médiathèque
 */

namespace App\Api\V2\State\Provider\Admin\Content;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Mapper\Admin\Content\AdminMediaFolderMapper;
use App\Api\V2\Output\Admin\Content\AdminMediaFolderPathItem;
use App\Api\V2\Resource\Admin\Content\AdminMediaFolder;
use App\Api\V2\Security\AdminPermissionResolver;
use App\Entity\Admin\Content\Media\MediaFolder;
use App\Service\Api\Admin\Content\ApiAdminMediaService;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminMediaFolder>
 */
final readonly class AdminMediaFolderProvider implements ProviderInterface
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
     * @return AdminMediaFolder
     * @throws NotFoundException
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminMediaFolder
    {
        return $this->map($this->find($uriVariables));
    }

    /**
     * Dossier de l'adresse, partagé avec les processors
     * @param array $uriVariables
     * @return MediaFolder
     * @throws NotFoundException
     */
    public function find(array $uriVariables): MediaFolder
    {
        return $this->mediaService->findFolder((int) ($uriVariables['id'] ?? 0)) ??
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
        return (new AdminMediaFolderMapper())->map(
            $folder,
            array_map(fn(array $item) => new AdminMediaFolderPathItem($item['id'], $item['name']), $folderPath),
            $this->permissionResolver->forContent($folder),
        );
    }
}
