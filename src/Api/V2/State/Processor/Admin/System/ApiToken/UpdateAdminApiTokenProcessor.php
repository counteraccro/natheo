<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Modifie un token d'API, son type restant celui de la création
 */

namespace App\Api\V2\State\Processor\Admin\System\ApiToken;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\System\ApiToken\UpdateApiTokenInput;
use App\Api\V2\Resource\Admin\System\ApiToken\AdminApiToken;
use App\Enum\Admin\System\ApiToken\ApiTokenRole;

final class UpdateAdminApiTokenProcessor extends AbstractAdminApiTokenProcessor
{
    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminApiToken
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminApiToken
    {
        /** @var UpdateApiTokenInput $data */
        $apiToken = $this->apiTokenService->update(
            $this->apiTokenProvider->find((int) ($uriVariables['id'] ?? 0)),
            $data->name,
            $data->comment,
            ApiTokenRole::tryFromSlug($data->role),
            $data->expiresAt,
            $data->disabled,
        );
        return $this->apiTokenProvider->map($apiToken);
    }
}
