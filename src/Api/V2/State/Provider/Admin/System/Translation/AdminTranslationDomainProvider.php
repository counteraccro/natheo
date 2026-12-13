<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider API v2 : un domaine de traduction et son avancement par langue
 */

namespace App\Api\V2\State\Provider\Admin\System\Translation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Mapper\Admin\System\Translation\AdminTranslationMapper;
use App\Api\V2\Resource\Admin\System\Translation\AdminTranslationDomain;
use App\Service\Api\Admin\System\Translation\ApiAdminTranslationService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminTranslationDomain>
 */
final readonly class AdminTranslationDomainProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminTranslationService $translationService,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminTranslationDomain
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminTranslationDomain
    {
        $domain = (string) ($uriVariables['domain'] ?? '');
        if (!$this->translationService->exists($domain)) {
            throw new NotFoundException(
                $this->translator->trans('translation.error.domain_not_found', domain: 'translation'),
            );
        }
        return (new AdminTranslationMapper())->mapDomain(
            $domain,
            $this->translationService->getDomainStatistics($domain),
        );
    }
}
