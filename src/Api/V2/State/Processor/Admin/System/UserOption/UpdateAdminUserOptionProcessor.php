<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Processor de PATCH /admin/user_options/{id} : enregistre une option de l'utilisateur de la session
 */

namespace App\Api\V2\State\Processor\Admin\System\UserOption;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\System\UserOption\UpdateUserOptionInput;
use App\Api\V2\Resource\Admin\System\UserOption\AdminUserOption;
use App\Api\V2\Security\CurrentUserResolver;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Service\Api\Admin\System\UserOption\ApiAdminUserOptionService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * @extends AbstractAdminProcessor<UpdateUserOptionInput, AdminUserOption>
 */
final class UpdateAdminUserOptionProcessor extends AbstractAdminProcessor
{
    public function __construct(
        private readonly ApiAdminUserOptionService $userOptionService,
        private readonly CurrentUserResolver $currentUserResolver,
    ) {}

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminUserOption
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminUserOption
    {
        return $this->userOptionService->update(
            $this->currentUserResolver->requireSession()->getUser(),
            (string) ($uriVariables['id'] ?? ''),
            $data->value,
        );
    }

    /**
     * Valeur enregistrée, l'option étant désignée par l'identifiant
     * @param mixed $resource
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        return $resource instanceof AdminUserOption && is_string($resource->value) ? $resource->value : null;
    }
}
