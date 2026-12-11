<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider de la recherche globale : une page de résultats d'un type, vide pour un module masqué
 */

namespace App\Api\V2\State\Provider\Admin\Global\Search;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\TraversablePaginator;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Filter\Admin\GlobalSearchTermFilter;
use App\Api\V2\Filter\Admin\GlobalSearchTypeFilter;
use App\Api\V2\Mapper\Admin\Global\Search\AdminSearchResultMapper;
use App\Api\V2\Resource\Admin\Global\Search\AdminSearchResult;
use App\Api\V2\State\Provider\Admin\AdminCollectionPaginator;
use App\Api\V2\State\Provider\Admin\AdminCollectionQueryReader;
use App\Service\Api\Admin\Global\Search\ApiAdminSearchService;

/**
 * @implements ProviderInterface<AdminSearchResult>
 */
final readonly class AdminSearchResultProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminSearchService $searchService,
        private AdminCollectionQueryReader $queryReader,
        private AdminCollectionPaginator $paginator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return TraversablePaginator<AdminSearchResult>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): TraversablePaginator
    {
        $query = $this->queryReader->read($operation, $context);
        $type = GlobalSearchTypeFilter::getValue($operation);
        $term = GlobalSearchTermFilter::getValue($operation);
        if (
            $type === null ||
            mb_strlen($term) < GlobalSearchTermFilter::MIN_LENGTH ||
            !$this->searchService->isTypeVisible($type)
        ) {
            return new TraversablePaginator(new \ArrayIterator([]), $query->page, $query->limit, 0);
        }

        $mapper = new AdminSearchResultMapper();
        $texts = [];
        return $this->paginator->paginate(
            $operation,
            $query,
            $this->searchService->search($type, $term, $query->page, $query->limit),
            function (array $row) use ($mapper, $type, $term, &$texts): AdminSearchResult {
                return $mapper->map(
                    $type,
                    $row,
                    $this->searchService->getExcerpts($texts[(int) $row['id']] ?? [], $term),
                    $this->searchService->getImage($type, $row),
                    $this->searchService->getPublicUrl($type, $row),
                );
            },
            function (array $rows) use ($type, &$texts): void {
                $texts = $this->searchService->getTexts($type, $rows);
            },
        );
    }
}
