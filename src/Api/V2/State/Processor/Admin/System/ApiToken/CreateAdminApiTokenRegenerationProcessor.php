<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Régénère la valeur d'un token d'API et la rend en clair, une seule fois
 */

namespace App\Api\V2\State\Processor\Admin\System\ApiToken;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\System\ApiToken\CreateApiTokenRegenerationInput;
use App\Api\V2\Resource\Admin\System\ApiToken\AdminApiTokenRegeneration;
use App\Enum\Admin\System\ApiToken\ApiTokenLogAction;

final class CreateAdminApiTokenRegenerationProcessor extends AbstractAdminApiTokenProcessor
{
    /**
     * Nom du token, pour le journal
     * @var string|null
     */
    private ?string $name = null;

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminApiTokenRegeneration
     */
    protected function write(
        mixed $data,
        Operation $operation,
        array $uriVariables,
        array $context,
    ): AdminApiTokenRegeneration {
        /** @var CreateApiTokenRegenerationInput $data */
        $apiToken = $this->apiTokenProvider->find((int) $data->apiToken?->id);
        $this->name = $apiToken->getName();

        $regeneration = new AdminApiTokenRegeneration();
        $regeneration->apiToken = (int) $apiToken->getId();
        $regeneration->token = $this->apiTokenService->regenerate($apiToken);
        return $regeneration;
    }

    /**
     * @param Operation $operation
     * @param mixed $data
     * @return string
     */
    protected function getLogAction(Operation $operation, mixed $data): string
    {
        return ApiTokenLogAction::REGENERATE->value;
    }

    /**
     * @param mixed $resource
     * @param array $uriVariables
     * @return string|null
     */
    protected function getLogResourceId(mixed $resource, array $uriVariables): ?string
    {
        return $resource instanceof AdminApiTokenRegeneration ? (string) $resource->apiToken : null;
    }

    /**
     * @param mixed $resource
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        return $this->name;
    }
}
