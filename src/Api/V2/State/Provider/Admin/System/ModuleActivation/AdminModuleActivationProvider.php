<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider de l'activation d'un module du back-office
 */

namespace App\Api\V2\State\Provider\Admin\System\ModuleActivation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Resource\Admin\System\ModuleActivation\AdminModuleActivation;
use App\Service\Api\Admin\System\ModuleActivation\ApiAdminModuleActivationService;
use Psr\Cache\InvalidArgumentException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminModuleActivation>
 */
final readonly class AdminModuleActivationProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminModuleActivationService $activationService,
        private AdminModuleActivationCollectionProvider $collectionProvider,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminModuleActivation
     * @throws NotFoundException si le module n'existe pas
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws InvalidArgumentException
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminModuleActivation
    {
        $module =
            $this->activationService->findModule((string) ($uriVariables['id'] ?? '')) ??
            throw new NotFoundException(
                $this->translator->trans('module_activation.error.module_not_found', domain: 'module_activation'),
            );
        return $this->collectionProvider->map($module);
    }
}
