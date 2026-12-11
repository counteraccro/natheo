<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider d'une option système : 404 pour une clé inconnue, 403 pour une option que l'utilisateur ne peut pas voir
 */

namespace App\Api\V2\State\Provider\Admin\System\SystemOption;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Resource\Admin\System\SystemOption\AdminSystemOption;
use App\Service\Api\Admin\System\SystemOption\ApiAdminSystemOptionService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminSystemOption>
 */
final readonly class AdminSystemOptionProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminSystemOptionService $systemOptionService,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminSystemOption
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminSystemOption
    {
        $definition =
            $this->systemOptionService->find((string) ($uriVariables['id'] ?? '')) ??
            throw new NotFoundException(
                $this->translator->trans('option_system.error.not_found', domain: 'option_system'),
            );
        if (!$this->systemOptionService->isVisible($definition)) {
            throw new ForbiddenException(
                $this->translator->trans('option_system.error.forbidden', domain: 'option_system'),
            );
        }
        if ($operation instanceof Patch && $definition->readOnly) {
            throw new ForbiddenException(
                $this->translator->trans('option_system.error.read_only', domain: 'option_system'),
            );
        }
        return $this->systemOptionService->map($definition);
    }
}
