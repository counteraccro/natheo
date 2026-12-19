<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Provider des options publiques du site
 */

namespace App\Api\V2\State\Provider\System\SiteOption;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Resource\System\SiteOption\SiteOption;
use App\EventListener\ApiLocaleListener;
use App\Service\Api\System\ApiSiteOptionService;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @implements ProviderInterface<SiteOption>
 */
final readonly class SiteOptionCollectionProvider implements ProviderInterface
{
    public function __construct(private ApiSiteOptionService $siteOptionService, private RequestStack $requestStack) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return SiteOption[]
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $locale = $this->requestStack->getCurrentRequest()?->attributes->get(ApiLocaleListener::ATTRIBUTE);
        return array_map(
            fn(array $option) => new SiteOption(...$option),
            $this->siteOptionService->getPublicOptions(is_string($locale) ? $locale : null),
        );
    }
}
