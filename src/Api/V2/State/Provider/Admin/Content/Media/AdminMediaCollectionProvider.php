<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider de la collection d'administration des médias
 */

namespace App\Api\V2\State\Provider\Admin\Content\Media;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\TraversablePaginator;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Filter\Admin\BooleanFilter;
use App\Api\V2\Filter\Admin\IdentifierFilter;
use App\Api\V2\Filter\Admin\MediaTypeFilter;
use App\Api\V2\Mapper\Admin\Content\Media\AdminMediaMapper;
use App\Api\V2\Output\Admin\Content\Media\AdminMediaFolderPathItem;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Resource\Admin\Content\Media\AdminMedia;
use App\Api\V2\Security\AdminPermissionResolver;
use App\Api\V2\State\Provider\Admin\AdminCollectionPaginator;
use App\Api\V2\State\Provider\Admin\AdminCollectionQueryReader;
use App\Entity\Admin\Content\Media\Media;
use App\Enum\Admin\Content\Media\MediaUsageType;
use App\Repository\Admin\Content\Media\MediaRepository;
use App\Service\Api\Admin\Content\Media\ApiAdminMediaService;

/**
 * @implements ProviderInterface<AdminMedia>
 */
final readonly class AdminMediaCollectionProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminMediaService $mediaService,
        private AdminCollectionQueryReader $queryReader,
        private AdminCollectionPaginator $paginator,
        private AdminPermissionResolver $permissionResolver,
    ) {}

    /**
     * Les chemins de dossiers de la page sont lus en une requête, après celle des médias
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return TraversablePaginator<AdminMedia>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): TraversablePaginator
    {
        $query = $this->queryReader->read($operation, $context);
        $mapper = new AdminMediaMapper(
            $this->mediaService->getLocales(),
            $this->mediaService->getContentLocale(),
            $this->mediaService->getDefaultLocale(),
        );
        $treePaths = [];
        $page = $this->paginator->paginate(
            $operation,
            $query,
            $this->mediaService->getCollection(
                $query,
                IdentifierFilter::getValue($operation, 'folder'),
                MediaTypeFilter::getValue($operation),
                BooleanFilter::isEnabled($operation, 'trash'),
                BooleanFilter::isEnabled($operation, 'missingAlt'),
            ),
            function (array $row) use ($mapper, &$treePaths): AdminMedia {
                /** @var Media $media */
                $media = $row[0];
                $resource = $mapper->mapSummary(
                    $media,
                    $row['title'],
                    $row['alt'],
                    [],
                    $this->mediaService->getUrl($media),
                    $this->mediaService->getThumbnailUrl($media),
                    $this->mediaService->getMediumUrl($media),
                    $this->countUsages($row),
                    $row['authorId'] === null
                        ? null
                        : new AdminAuthor((int) $row['authorId'], (string) $row['authorLogin']),
                    $this->permissionResolver->forContent($media),
                );
                $treePaths[$resource->id] = (string) $row['folderTreePath'];
                return $resource;
            },
        );

        $folderPaths = $this->mediaService->resolveFolderPaths($treePaths);
        foreach ($page as $resource) {
            $resource->folderPath = array_map(
                fn(array $item) => new AdminMediaFolderPathItem($item['id'], $item['name']),
                $folderPaths[$treePaths[$resource->id]] ?? [],
            );
        }
        return $page;
    }

    /**
     * @param array<string, mixed> $row
     * @return int
     */
    private function countUsages(array $row): int
    {
        $count = 0;
        foreach (MediaUsageType::cases() as $type) {
            $count += (int) $row[MediaRepository::USAGE_COUNT_PREFIX . $type->value];
        }
        return $count;
    }
}
