<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider API v2 : traduction d'une clé dans une langue
 */

namespace App\Api\V2\State\Provider\Admin\System\Translation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Mapper\Admin\System\Translation\AdminTranslationMapper;
use App\Api\V2\Resource\Admin\System\Translation\AdminTranslationMessage;
use App\Service\Api\Admin\System\Translation\ApiAdminTranslationService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminTranslationMessage>
 */
final readonly class AdminTranslationMessageProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminTranslationService $translationService,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminTranslationMessage
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): AdminTranslationMessage {
        $message = $this->translationService->findMessage(
            (string) ($uriVariables['domain'] ?? ''),
            (string) ($uriVariables['locale'] ?? ''),
            (string) ($uriVariables['key'] ?? ''),
        );
        if ($message === null) {
            throw new NotFoundException(
                $this->translator->trans('translation.error.message_not_found', domain: 'translation'),
            );
        }
        return (new AdminTranslationMapper())->mapMessage($message);
    }
}
