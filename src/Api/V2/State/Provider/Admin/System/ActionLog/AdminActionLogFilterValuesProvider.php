<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider des valeurs des filtres du journal des actions
 */

namespace App\Api\V2\State\Provider\Admin\System\ActionLog;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Resource\Admin\System\ActionLog\AdminActionLogFilterValues;
use App\Service\Api\Admin\System\Log\ApiAdminActionLogService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * @implements ProviderInterface<AdminActionLogFilterValues>
 */
final readonly class AdminActionLogFilterValuesProvider implements ProviderInterface
{
    public function __construct(private ApiAdminActionLogService $actionLogService) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminActionLogFilterValues
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): AdminActionLogFilterValues {
        $values = $this->actionLogService->getFilterValues();
        $resource = new AdminActionLogFilterValues();
        $resource->users = array_map(fn(array $user) => new AdminAuthor($user['id'], $user['login']), $values['users']);
        $resource->modules = $values['modules'];
        $resource->actions = $values['actions'];
        return $resource;
    }
}
