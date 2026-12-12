<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider API v2 : traductions d'un domaine dans une langue
 */

namespace App\Api\V2\State\Provider\Admin\System\Translation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Mapper\Admin\System\Translation\AdminTranslationMapper;
use App\Api\V2\Resource\Admin\System\Translation\AdminTranslationSet;
use App\Service\Api\Admin\System\Translation\ApiAdminTranslationService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminTranslationSet>
 */
final readonly class AdminTranslationSetProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminTranslationService $translationService,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminTranslationSet
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminTranslationSet
    {
        return $this->find((string) ($uriVariables['domain'] ?? ''), (string) ($uriVariables['locale'] ?? ''));
    }

    /**
     * @param string $domain
     * @param string $locale
     * @return AdminTranslationSet
     * @throws NotFoundException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function find(string $domain, string $locale): AdminTranslationSet
    {
        if (!$this->translationService->exists($domain, $locale)) {
            throw new NotFoundException(
                $this->translator->trans('translation.error.domain_not_found', domain: 'translation'),
            );
        }
        return (new AdminTranslationMapper())->mapSet(
            $domain,
            $locale,
            $this->translationService->getReferenceLocale(),
            $this->translationService->getSetStatistics($domain, $locale),
        );
    }
}
