<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Conversion d'un token d'API, ou d'une ligne de la collection, en ressource AdminApiToken
 */

namespace App\Api\V2\Mapper\Admin\System\ApiToken;

use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\System\ApiToken\AdminApiToken;
use App\Entity\Admin\System\ApiToken;
use App\Enum\Admin\System\ApiToken\ApiTokenRole;
use App\Enum\Admin\System\ApiToken\ApiTokenScope;

final readonly class AdminApiTokenMapper
{
    /**
     * Ressource d'un token chargé
     * @param ApiToken $apiToken
     * @param ApiTokenRole|null $role
     * @param Permissions $permissions
     * @return AdminApiToken
     */
    public function map(ApiToken $apiToken, ?ApiTokenRole $role, Permissions $permissions): AdminApiToken
    {
        return $this->mapSummary(
            [
                'id' => $apiToken->getId(),
                'name' => $apiToken->getName(),
                'comment' => $apiToken->getComment(),
                'scope' => $apiToken->getScope(),
                'expiresAt' => $apiToken->getExpiresAt(),
                'disabled' => $apiToken->isDisabled(),
                'lastUsedAt' => $apiToken->getLastUsedAt(),
                'createdAt' => $apiToken->getCreatedAt(),
                'updateAt' => $apiToken->getUpdateAt(),
            ],
            $role,
            $permissions,
        );
    }

    /**
     * Ressource d'une ligne de la collection (voir ApiTokenRepository::getAdminCollection())
     * @param array<string, mixed> $row
     * @param ApiTokenRole|null $role
     * @param Permissions $permissions
     * @return AdminApiToken
     */
    public function mapSummary(array $row, ?ApiTokenRole $role, Permissions $permissions): AdminApiToken
    {
        $scope = $row['scope'] instanceof ApiTokenScope ? $row['scope'] : ApiTokenScope::from((string) $row['scope']);
        $expiresAt = $row['expiresAt'];
        $resource = new AdminApiToken();
        $resource->id = (int) $row['id'];
        $resource->name = (string) $row['name'];
        $resource->comment = $row['comment'];
        $resource->scope = $scope->getSlug();
        $resource->role = $role?->getSlug();
        $resource->expiresAt = $expiresAt?->format(\DateTimeInterface::ATOM);
        $resource->expired = $expiresAt !== null && $expiresAt <= new \DateTimeImmutable();
        $resource->disabled = (bool) $row['disabled'];
        $resource->lastUsedAt = $row['lastUsedAt']?->format(\DateTimeInterface::ATOM);
        $resource->createdAt = $row['createdAt']?->format(\DateTimeInterface::ATOM);
        $resource->updatedAt = $row['updateAt']?->format(\DateTimeInterface::ATOM);
        $resource->permissions = $permissions;
        return $resource;
    }
}
