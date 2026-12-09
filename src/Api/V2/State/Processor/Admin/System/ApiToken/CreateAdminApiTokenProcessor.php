<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Crée un token d'API et rend sa valeur en clair, une seule fois
 */

namespace App\Api\V2\State\Processor\Admin\System\ApiToken;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\System\ApiToken\CreateApiTokenInput;
use App\Api\V2\Resource\Admin\System\ApiToken\AdminApiToken;
use App\Enum\Admin\System\ApiToken\ApiTokenRole;
use App\Enum\Admin\System\ApiToken\ApiTokenScope;

final class CreateAdminApiTokenProcessor extends AbstractAdminApiTokenProcessor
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
        /** @var CreateApiTokenInput $data */
        ['apiToken' => $apiToken, 'token' => $token] = $this->apiTokenService->create(
            $data->name,
            $data->comment,
            ApiTokenScope::tryFromSlug($data->scope) ?? ApiTokenScope::PUBLIC,
            ApiTokenRole::tryFromSlug($data->role),
            $data->expiresAt,
            $data->disabled,
        );
        $resource = $this->apiTokenProvider->map($apiToken);
        $resource->token = $token;
        return $resource;
    }
}
