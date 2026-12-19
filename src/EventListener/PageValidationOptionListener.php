<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Libère les pages en attente de validation quand l'option page_validation est désactivée
 */

namespace App\EventListener;

use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Admin\Option\OptionChangedEvent;
use App\Service\Api\Admin\Content\Page\ApiAdminPageValidationService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
final readonly class PageValidationOptionListener
{
    public function __construct(private ApiAdminPageValidationService $pageValidationService) {}

    /**
     * Les pages en attente ne sont pas publiées : elles redeviennent modifiables
     * @param OptionChangedEvent $event
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function __invoke(OptionChangedEvent $event): void
    {
        if ($event->definition->key === SystemOption::PAGE_VALIDATION && $event->value === false) {
            $this->pageValidationService->clearAllPending();
        }
    }
}
