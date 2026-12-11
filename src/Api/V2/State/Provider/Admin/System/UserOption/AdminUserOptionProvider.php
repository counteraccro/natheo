<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Provider d'une option de l'utilisateur de la session
 */

namespace App\Api\V2\State\Provider\Admin\System\UserOption;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Resource\Admin\System\UserOption\AdminUserOption;
use App\Api\V2\Security\CurrentUserResolver;
use App\Service\Api\Admin\System\UserOption\ApiAdminUserOptionService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminUserOption>
 */
final readonly class AdminUserOptionProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminUserOptionService $userOptionService,
        private CurrentUserResolver $currentUserResolver,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminUserOption
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminUserOption
    {
        $option =
            $this->userOptionService->getOption(
                $this->currentUserResolver->requireSession()->getUser(),
                (string) ($uriVariables['id'] ?? ''),
            ) ?? throw new NotFoundException($this->translator->trans('user.option.error.not_found', domain: 'user'));
        if ($operation instanceof Patch && !$option->permissions->edit) {
            throw new ForbiddenException($this->translator->trans('user.option.error.read_only', domain: 'user'));
        }
        return $option;
    }
}
