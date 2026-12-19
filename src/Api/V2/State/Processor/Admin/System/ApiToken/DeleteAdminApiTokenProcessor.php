<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Supprime un token d'API
 */

namespace App\Api\V2\State\Processor\Admin\System\ApiToken;

use ApiPlatform\Metadata\Operation;

final class DeleteAdminApiTokenProcessor extends AbstractAdminApiTokenProcessor
{
    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return null
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): null
    {
        $this->apiTokenService->delete($this->apiTokenProvider->find((int) ($uriVariables['id'] ?? 0)));
        return null;
    }
}
