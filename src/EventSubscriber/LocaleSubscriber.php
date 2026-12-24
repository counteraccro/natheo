<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Force la locale en fonction des options du user
 */
namespace App\EventSubscriber;

use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Option\UserOption;
use App\EventListener\ApiLocaleListener;
use App\Service\Admin\Option\SystemOptions;
use App\Service\Admin\Option\UserOptions;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Translation\LocaleSwitcher;

class LocaleSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly UserOptions $userOptions,
        private readonly LocaleSwitcher $localeSwitcher,
        private readonly Security $security,
        private readonly SystemOptions $systemOptions,
        #[Autowire('%app.installed%')] private readonly bool $installed,
    ) {}

    /**
     * @param ControllerEvent $event
     * @return void
     */
    public function onKernelController(ControllerEvent $event): void
    {
        // Langue de l'API v2 déjà fixée par ApiLocaleListener
        if ($event->getRequest()->attributes->has(ApiLocaleListener::ATTRIBUTE)) {
            return;
        }

        // Page d'erreur : elle choisit sa langue et s'affiche même si la base est en panne
        if ($event->getRequest()->attributes->get('exception') instanceof \Throwable) {
            return;
        }

        // Pendant l'installation, la langue est celle de l'adresse
        if (!$this->installed) {
            $this->localeSwitcher->setLocale($event->getRequest()->getLocale());
            return;
        }

        $user = $this->security->getUser();
        $this->localeSwitcher->setLocale(
            $user instanceof User
                ? $this->userOptions->string($user, UserOption::LANGUAGE)
                : $this->systemOptions->defaultLanguage(),
        );
    }

    /**
     * @return string[]
     */
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::CONTROLLER => 'onKernelController',
        ];
    }
}
