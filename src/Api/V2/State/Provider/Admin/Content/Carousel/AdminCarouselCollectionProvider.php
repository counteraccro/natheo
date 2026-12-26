<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider de la collection d'administration des carrousels
 */

namespace App\Api\V2\State\Provider\Admin\Content\Carousel;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\TraversablePaginator;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Mapper\Admin\Content\Carousel\AdminCarouselMapper;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Resource\Admin\Content\Carousel\AdminCarousel;
use App\Api\V2\Security\AdminPermissionResolver;
use App\Api\V2\State\Provider\Admin\AdminCollectionPaginator;
use App\Api\V2\State\Provider\Admin\AdminCollectionQueryReader;
use App\Entity\Admin\Content\Media\Media;
use App\Service\Api\Admin\Content\Carousel\ApiAdminCarouselService;
use App\Service\Api\Admin\Content\Media\ApiAdminMediaService;

/**
 * @implements ProviderInterface<AdminCarousel>
 */
final readonly class AdminCarouselCollectionProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminCarouselService $carouselService,
        private AdminCollectionQueryReader $queryReader,
        private AdminCollectionPaginator $paginator,
        private AdminPermissionResolver $permissionResolver,
        private ApiAdminMediaService $mediaService,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return TraversablePaginator<AdminCarousel>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): TraversablePaginator
    {
        $query = $this->queryReader->read($operation, $context);
        $mapper = new AdminCarouselMapper(
            $this->carouselService->getLocales(),
            $this->carouselService->getContentLocale(),
            $this->carouselService->getDefaultLocale(),
        );
        $previews = [];
        return $this->paginator->paginate(
            $operation,
            $query,
            $this->carouselService->getCollection($query),
            function (array $row) use ($mapper, &$previews): AdminCarousel {
                return $mapper->mapSummary(
                    $row[0],
                    $row['title'],
                    (int) $row['imageCount'],
                    (int) $row['visibleImageCount'],
                    (int) $row['pageCount'],
                    (int) $row['faqCount'],
                    $this->getPreviewUrls($previews[(int) $row[0]->getId()] ?? []),
                    $row['authorId'] === null
                        ? null
                        : new AdminAuthor((int) $row['authorId'], (string) $row['authorLogin']),
                    $this->permissionResolver->forContent($row[0]),
                );
            },
            function (array $rows) use (&$previews): void {
                $previews = $this->carouselService->getPreviewMedias(
                    array_map(fn(array $row) => (int) $row[0]->getId(), $rows),
                );
            },
        );
    }

    /**
     * Miniature de chaque média, à défaut son fichier
     * @param Media[] $medias
     * @return string[]
     */
    private function getPreviewUrls(array $medias): array
    {
        return array_values(
            array_filter(
                array_map(
                    fn(Media $media) => $this->mediaService->getThumbnailUrl($media) ??
                        $this->mediaService->getUrl($media),
                    $medias,
                ),
            ),
        );
    }
}
