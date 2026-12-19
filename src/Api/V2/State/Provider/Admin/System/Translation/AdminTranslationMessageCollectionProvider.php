<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider API v2 : traductions d'un domaine dans une langue, filtrées et paginées
 */

namespace App\Api\V2\State\Provider\Admin\System\Translation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\TraversablePaginator;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Filter\Admin\TranslationMessageStateFilter;
use App\Api\V2\Mapper\Admin\System\Translation\AdminTranslationMapper;
use App\Api\V2\Resource\Admin\System\Translation\AdminTranslationMessage;
use App\Api\V2\State\Provider\Admin\AdminCollectionQueryReader;
use App\Service\Api\Admin\System\Translation\ApiAdminTranslationService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminTranslationMessage>
 */
final readonly class AdminTranslationMessageCollectionProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminTranslationService $translationService,
        private AdminCollectionQueryReader $queryReader,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return TraversablePaginator
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): TraversablePaginator
    {
        $domain = (string) ($uriVariables['domain'] ?? '');
        $locale = (string) ($uriVariables['locale'] ?? '');
        if (!$this->translationService->exists($domain, $locale)) {
            throw new NotFoundException(
                $this->translator->trans('translation.error.domain_not_found', domain: 'translation'),
            );
        }

        $query = $this->queryReader->read($operation, $context);
        $messages = $this->translationService->getMessages(
            $domain,
            $locale,
            $query->search,
            TranslationMessageStateFilter::getValue($operation),
        );
        $mapper = new AdminTranslationMapper();
        return new TraversablePaginator(
            new \ArrayIterator(
                array_map(
                    fn(array $message) => $mapper->mapMessage($message),
                    array_slice($messages, ($query->page - 1) * $query->limit, $query->limit),
                ),
            ),
            $query->page,
            $query->limit,
            count($messages),
        );
    }
}
