<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider API v2 : lignes d'un fichier de log filtrées et paginées, plus récentes d'abord
 */

namespace App\Api\V2\State\Provider\Admin\System\Log;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\TraversablePaginator;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Filter\Admin\LogLevelGroupFilter;
use App\Api\V2\Mapper\Admin\System\Log\AdminLogMapper;
use App\Api\V2\Resource\Admin\System\Log\AdminLogEntry;
use App\Api\V2\State\Provider\Admin\AdminCollectionQueryReader;
use App\Service\Api\Admin\System\Log\ApiAdminLogService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminLogEntry>
 */
final readonly class AdminLogEntryCollectionProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminLogService $logService,
        private AdminCollectionQueryReader $queryReader,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return TraversablePaginator
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): TraversablePaginator
    {
        $file = $this->logService->findFile((string) ($uriVariables['fileId'] ?? ''));
        if ($file === null) {
            throw new NotFoundException($this->translator->trans('log.error.file_not_found', domain: 'log'));
        }

        $query = $this->queryReader->read($operation, $context);
        $entries = $this->logService->getEntries(
            $file,
            LogLevelGroupFilter::getValue($operation),
            $query->search,
            $query->page,
            $query->limit,
        );
        $mapper = new AdminLogMapper();
        return new TraversablePaginator(
            new \ArrayIterator(
                array_map(fn(array $entry) => $mapper->mapEntry($file['id'], $entry), $entries['items']),
            ),
            $query->page,
            $query->limit,
            $entries['total'],
        );
    }
}
