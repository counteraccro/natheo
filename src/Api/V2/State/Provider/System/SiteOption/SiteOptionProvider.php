<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Provider d'une option publique du site par sa clé
 */

namespace App\Api\V2\State\Provider\System\SiteOption;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Resource\System\SiteOption\SiteOption;
use App\EventListener\ApiLocaleListener;
use App\Service\Api\System\ApiSiteOptionService;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<SiteOption>
 */
final readonly class SiteOptionProvider implements ProviderInterface
{
    public function __construct(
        private ApiSiteOptionService $siteOptionService,
        private RequestStack $requestStack,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return SiteOption
     * @throws NotFoundException
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): SiteOption
    {
        $locale = $this->requestStack->getCurrentRequest()?->attributes->get(ApiLocaleListener::ATTRIBUTE);
        $option = $this->siteOptionService->findPublicOption(
            (string) $uriVariables['key'],
            is_string($locale) ? $locale : null,
        );
        if ($option === null) {
            throw new NotFoundException(
                $this->translator->trans('api_errors.find.option.system.not.found', domain: 'api_errors'),
            );
        }
        return new SiteOption(...$option);
    }
}
