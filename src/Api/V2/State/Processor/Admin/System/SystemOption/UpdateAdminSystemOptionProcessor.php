<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Processor de PATCH /admin/system_options/{id} : enregistre une option système, journalisée sans sa valeur
 */

namespace App\Api\V2\State\Processor\Admin\System\SystemOption;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\System\SystemOption\UpdateSystemOptionInput;
use App\Api\V2\Resource\Admin\System\SystemOption\AdminSystemOption;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Service\Api\Admin\System\SystemOption\ApiAdminSystemOptionService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * @extends AbstractAdminProcessor<UpdateSystemOptionInput, AdminSystemOption>
 */
final class UpdateAdminSystemOptionProcessor extends AbstractAdminProcessor
{
    public function __construct(private readonly ApiAdminSystemOptionService $systemOptionService) {}

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminSystemOption
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminSystemOption
    {
        $definition = $this->systemOptionService->find((string) ($uriVariables['id'] ?? ''));
        return $this->systemOptionService->update($definition, $data);
    }

    /**
     * Libellé de l'option, sa valeur pouvant être un script ou un token
     * @param mixed $resource
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        return $resource instanceof AdminSystemOption ? $resource->label : null;
    }
}
