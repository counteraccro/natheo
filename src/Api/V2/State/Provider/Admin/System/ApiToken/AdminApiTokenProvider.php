<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider d'un token d'API de l'administration, token interne exclu
 */

namespace App\Api\V2\State\Provider\Admin\System\ApiToken;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Mapper\Admin\System\ApiToken\AdminApiTokenMapper;
use App\Api\V2\Resource\Admin\System\ApiToken\AdminApiToken;
use App\Api\V2\Security\AdminPermissionResolver;
use App\Entity\Admin\System\ApiToken;
use App\Service\Api\Admin\System\ApiToken\ApiAdminApiTokenService;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class AdminApiTokenProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminApiTokenService $apiTokenService,
        private AdminPermissionResolver $permissionResolver,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminApiToken
     * @throws NotFoundException
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminApiToken
    {
        $apiToken = $this->find((int) ($uriVariables['id'] ?? 0));

        // Token désigné par son IRI dans un corps de requête : seule son identité sert
        if ($context['api_denormalize'] ?? false) {
            $resource = new AdminApiToken();
            $resource->id = (int) $apiToken->getId();
            return $resource;
        }
        return $this->map($apiToken);
    }

    /**
     * Token de l'identifiant, partagé avec les processors
     * @param int $id
     * @return ApiToken
     * @throws NotFoundException
     */
    public function find(int $id): ApiToken
    {
        return $this->apiTokenService->find($id) ??
            throw new NotFoundException($this->translator->trans('api_token.error.not_found', domain: 'api_token'));
    }

    /**
     * Ressource complète d'un token, partagée avec les processors
     * @param ApiToken $apiToken
     * @return AdminApiToken
     */
    public function map(ApiToken $apiToken): AdminApiToken
    {
        return (new AdminApiTokenMapper())->map(
            $apiToken,
            $this->apiTokenService->getRole($apiToken->getScope(), $apiToken->getRoles()),
            $this->permissionResolver->forModuleItem(),
        );
    }
}
