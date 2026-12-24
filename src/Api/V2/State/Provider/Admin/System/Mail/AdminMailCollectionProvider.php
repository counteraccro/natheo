<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fournit la liste des emails
 */

namespace App\Api\V2\State\Provider\Admin\System\Mail;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\TraversablePaginator;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Mapper\Admin\System\Mail\AdminMailMapper;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\System\Mail\AdminMail;
use App\Api\V2\State\Provider\Admin\AdminCollectionQueryReader;
use App\Entity\Admin\System\Mail;
use App\Service\Api\Admin\System\Mail\ApiAdminMailService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * @implements ProviderInterface<AdminMail>
 */
final readonly class AdminMailCollectionProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminMailService $mailService,
        private AdminCollectionQueryReader $queryReader,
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
        $query = $this->queryReader->read($operation, $context);
        $result = $this->mailService->getCollection($query);
        $mapper = new AdminMailMapper($this->mailService->getLocales());
        return new TraversablePaginator(
            new \ArrayIterator(
                array_map(
                    fn(Mail $mail) => $mapper->mapSummary(
                        $mail,
                        $this->mailService->getTitle($mail),
                        $this->mailService->getDescription($mail),
                        new Permissions(edit: $this->mailService->canEdit($mail), disable: false, delete: false),
                    ),
                    $result['items'],
                ),
            ),
            $query->page,
            $query->limit,
            $result['total'],
        );
    }
}
