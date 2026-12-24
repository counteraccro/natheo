<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Liste des notifications de l'utilisateur de la session
 */

namespace App\Api\V2\State\Provider\Admin\Global\Notification;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\TraversablePaginator;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Filter\Admin\BooleanFilter;
use App\Api\V2\Resource\Admin\Global\Notification\AdminNotification;
use App\Api\V2\Security\CurrentUserResolver;
use App\Api\V2\State\Provider\Admin\AdminCollectionPaginator;
use App\Api\V2\State\Provider\Admin\AdminCollectionQueryReader;
use App\Service\Api\Admin\Global\Notification\ApiAdminNotificationService;

/**
 * @implements ProviderInterface<AdminNotification>
 */
final readonly class AdminNotificationCollectionProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminNotificationService $notificationService,
        private AdminNotificationProvider $notificationProvider,
        private CurrentUserResolver $currentUserResolver,
        private AdminCollectionQueryReader $queryReader,
        private AdminCollectionPaginator $paginator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return TraversablePaginator<AdminNotification>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): TraversablePaginator
    {
        $query = $this->queryReader->read($operation, $context);
        return $this->paginator->paginate(
            $operation,
            $query,
            $this->notificationService->getCollection(
                $this->currentUserResolver->requireSession()->getUser(),
                BooleanFilter::getValue($operation, AdminNotification::READ_PARAMETER),
                $query,
            ),
            $this->notificationProvider->map(...),
        );
    }
}
