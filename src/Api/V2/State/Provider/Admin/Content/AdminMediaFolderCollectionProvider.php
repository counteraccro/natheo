<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider de la collection d'administration des dossiers de la médiathèque
 */

namespace App\Api\V2\State\Provider\Admin\Content;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\TraversablePaginator;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Filter\Admin\BooleanFilter;
use App\Api\V2\Filter\Admin\IdentifierFilter;
use App\Api\V2\Mapper\Admin\Content\AdminMediaFolderMapper;
use App\Api\V2\Output\Admin\Content\AdminMediaFolderPathItem;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Resource\Admin\Content\AdminMediaFolder;
use App\Api\V2\Security\AdminPermissionResolver;
use App\Api\V2\State\Provider\Admin\AdminCollectionPaginator;
use App\Api\V2\State\Provider\Admin\AdminCollectionQueryReader;
use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\Content\Media\MediaFolder;
use App\Repository\Admin\Content\Media\MediaFolderRepository;
use App\Service\Api\Admin\Content\ApiAdminMediaFolderService;
use App\Service\Api\Admin\Content\ApiAdminMediaService;

/**
 * @implements ProviderInterface<AdminMediaFolder>
 */
final readonly class AdminMediaFolderCollectionProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminMediaFolderService $folderService,
        private ApiAdminMediaService $mediaService,
        private AdminCollectionQueryReader $queryReader,
        private AdminCollectionPaginator $paginator,
        private AdminPermissionResolver $permissionResolver,
    ) {}

    /**
     * Les chemins des dossiers parents et les aperçus de la page sont lus en une requête chacun, après celle des
     * dossiers
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return TraversablePaginator<AdminMediaFolder>|AdminMediaFolder[]
     */
    public function provide(
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): TraversablePaginator|array {
        $mapper = new AdminMediaFolderMapper();
        $map = fn(array $row): AdminMediaFolder => $this->mapRow($mapper, $row);

        if (BooleanFilter::isEnabled($operation, 'tree')) {
            $resources = array_map($map, $this->folderService->getTree());
            $this->complete($resources, false);
            return $resources;
        }

        $query = $this->queryReader->read($operation, $context);
        if ($query->orderField === null) {
            $query = new AdminCollectionQuery(
                $query->page,
                $query->limit,
                $query->search,
                $query->searchFields,
                'name',
                \SortDirection::Ascending,
                $query->status,
                $query->authorId,
            );
        }
        $page = $this->paginator->paginate(
            $operation,
            $query,
            $this->folderService->getCollection(
                $query,
                IdentifierFilter::getValue($operation, 'parent'),
                BooleanFilter::isEnabled($operation, 'trash'),
            ),
            $map,
        );
        $this->complete(iterator_to_array($page, false), true);
        return $page;
    }

    /**
     * @param AdminMediaFolderMapper $mapper
     * @param array<string|int, mixed> $row
     * @return AdminMediaFolder
     */
    private function mapRow(AdminMediaFolderMapper $mapper, array $row): AdminMediaFolder
    {
        /** @var MediaFolder $folder */
        $folder = $row[0];
        $resource = $mapper->map(
            $folder,
            [],
            [
                'mediaCount' => (int) $row[MediaFolderRepository::STAT_PREFIX . 'mediaCount'],
                'size' => (int) $row[MediaFolderRepository::STAT_PREFIX . 'size'],
                'folderCount' => (int) $row[MediaFolderRepository::STAT_PREFIX . 'folderCount'],
            ],
            [],
            $row['authorId'] === null ? null : new AdminAuthor((int) $row['authorId'], (string) $row['authorLogin']),
            $this->permissionResolver->forContent($folder),
        );
        $resource->folderPath = $this->parentPath($folder);
        return $resource;
    }

    /**
     * Chemin d'identifiants du parent, remplacé par le chemin nommé dans complete()
     * @param MediaFolder $folder
     * @return AdminMediaFolderPathItem[]
     */
    private function parentPath(MediaFolder $folder): array
    {
        $ids = array_values(array_filter(explode('/', $folder->getTreePath()), 'is_numeric'));
        array_pop($ids);
        return array_map(fn(string $id) => new AdminMediaFolderPathItem((int) $id, ''), $ids);
    }

    /**
     * Nomme les chemins des dossiers parents et ajoute les aperçus
     * @param AdminMediaFolder[] $resources
     * @param bool $resolvePaths faux quand tous les dossiers sont listés et nomment eux-mêmes leurs parents
     * @return void
     */
    private function complete(array $resources, bool $resolvePaths): void
    {
        $previews = $this->folderService->findPreviewUrls(
            array_map(fn(AdminMediaFolder $r) => $r->id, array_filter($resources, fn($r) => !$r->trashed)),
        );
        $names = [];
        if (!$resolvePaths) {
            foreach ($resources as $resource) {
                $names[$resource->id] = $resource->name;
            }
        }
        $treePaths = [];
        foreach ($resources as $resource) {
            $treePaths[$resource->id] = $this->treePathOf($resource->folderPath);
        }
        $paths = $resolvePaths ? $this->mediaService->resolveFolderPaths($treePaths) : [];

        foreach ($resources as $resource) {
            $resource->previewUrls = $resource->trashed ? [] : $previews[$resource->id] ?? [];
            $resource->folderPath = $resolvePaths
                ? array_map(
                    fn(array $item) => new AdminMediaFolderPathItem($item['id'], $item['name']),
                    $paths[$treePaths[$resource->id]] ?? [],
                )
                : array_map(
                    fn(AdminMediaFolderPathItem $item) => new AdminMediaFolderPathItem(
                        $item->id,
                        $names[$item->id] ?? '',
                    ),
                    $resource->folderPath,
                );
        }
    }

    /**
     * @param AdminMediaFolderPathItem[] $folderPath
     * @return string
     */
    private function treePathOf(array $folderPath): string
    {
        return $folderPath === []
            ? '/'
            : '/' . implode('/', array_map(fn(AdminMediaFolderPathItem $item) => $item->id, $folderPath)) . '/';
    }
}
