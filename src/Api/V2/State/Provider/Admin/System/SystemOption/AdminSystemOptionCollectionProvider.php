<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider des options système visibles par l'utilisateur
 */

namespace App\Api\V2\State\Provider\Admin\System\SystemOption;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Resource\Admin\System\SystemOption\AdminSystemOption;
use App\Service\Api\Admin\System\SystemOption\ApiAdminSystemOptionService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * @implements ProviderInterface<AdminSystemOption>
 */
final readonly class AdminSystemOptionCollectionProvider implements ProviderInterface
{
    public function __construct(private ApiAdminSystemOptionService $systemOptionService) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminSystemOption[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return $this->systemOptionService->getOptions();
    }
}
