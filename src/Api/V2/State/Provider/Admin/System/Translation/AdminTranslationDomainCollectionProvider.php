<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider API v2 : domaines de traduction modifiables et leur avancement par langue
 */

namespace App\Api\V2\State\Provider\Admin\System\Translation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Mapper\Admin\System\Translation\AdminTranslationMapper;
use App\Api\V2\Resource\Admin\System\Translation\AdminTranslationDomain;
use App\Service\Api\Admin\System\Translation\ApiAdminTranslationService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * @implements ProviderInterface<AdminTranslationDomain>
 */
final readonly class AdminTranslationDomainCollectionProvider implements ProviderInterface
{
    public function __construct(private ApiAdminTranslationService $translationService) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminTranslationDomain[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $mapper = new AdminTranslationMapper();
        $domains = [];
        foreach ($this->translationService->getAllStatistics() as $domain => $statistics) {
            $domains[] = $mapper->mapDomain((string) $domain, $statistics);
        }
        return $domains;
    }
}
