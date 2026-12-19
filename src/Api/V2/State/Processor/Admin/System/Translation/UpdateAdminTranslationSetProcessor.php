<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Processor API v2 : enregistre en un lot les traductions modifiées d'un domaine dans une langue
 */

namespace App\Api\V2\State\Processor\Admin\System\Translation;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\System\Translation\UpdateTranslationSetInput;
use App\Api\V2\Resource\Admin\System\Translation\AdminTranslationSet;
use App\Api\V2\Security\CurrentUserResolver;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Api\V2\State\Provider\Admin\System\Translation\AdminTranslationSetProvider;
use App\Service\Api\Admin\System\Translation\ApiAdminTranslationService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * @extends AbstractAdminProcessor<UpdateTranslationSetInput, AdminTranslationSet>
 */
final class UpdateAdminTranslationSetProcessor extends AbstractAdminProcessor
{
    public function __construct(
        private readonly ApiAdminTranslationService $translationService,
        private readonly AdminTranslationSetProvider $setProvider,
        private readonly CurrentUserResolver $currentUserResolver,
    ) {}

    /**
     * Clés dont la valeur servie a changé lors de l'écriture
     * @var string[]
     */
    private array $changedKeys = [];

    /**
     * @param UpdateTranslationSetInput $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminTranslationSet
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function write(
        mixed $data,
        Operation $operation,
        array $uriVariables,
        array $context,
    ): AdminTranslationSet {
        $domain = (string) ($uriVariables['domain'] ?? '');
        $locale = (string) ($uriVariables['locale'] ?? '');
        $values = [];
        foreach ($data->messages as $message) {
            $values[$message->key] = $message->value;
        }
        $this->changedKeys = $this->translationService->saveMessages(
            $domain,
            $locale,
            $values,
            $this->currentUserResolver->getUser(),
        );
        return $this->setProvider->find($domain, $locale);
    }

    /**
     * @param mixed $resource
     * @param array $uriVariables
     * @return string|null
     */
    protected function getLogResourceId(mixed $resource, array $uriVariables): ?string
    {
        return ($uriVariables['domain'] ?? '') . '.' . ($uriVariables['locale'] ?? '');
    }

    /**
     * Clés dont la valeur servie a changé
     * @param mixed $previous
     * @param mixed $result
     * @param mixed $data
     * @return string[]
     */
    protected function getLogChanges(mixed $previous, mixed $result, mixed $data): array
    {
        return $this->changedKeys;
    }
}
