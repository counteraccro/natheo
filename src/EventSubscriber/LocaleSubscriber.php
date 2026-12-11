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
use App\Enum\Installation\OptionInstallation;
use App\EventListener\ApiLocaleListener;
use App\Service\Admin\Option\SystemOptions;
use App\Service\Admin\Option\UserOptions;
use App\Service\Global\Database\DataBase;
use Doctrine\DBAL\Exception;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Translation\LocaleSwitcher;

class LocaleSubscriber implements EventSubscriberInterface
{
    /**
     * Base installée, vérifiée une seule fois
     * @var bool
     */
    private bool $installed = false;

    public function __construct(
        private readonly UserOptions $userOptions,
        private readonly LocaleSwitcher $localeSwitcher,
        private readonly Security $security,
        private readonly SystemOptions $systemOptions,
        private readonly DataBase $dataBase,
    ) {}

    /**
     * @param ControllerEvent $event
     * @return void
     * @throws Exception
     */
    public function onKernelController(ControllerEvent $event): void
    {
        // Langue de l'API v2 déjà fixée par ApiLocaleListener
        if ($event->getRequest()->attributes->has(ApiLocaleListener::ATTRIBUTE)) {
            return;
        }

        // Lors de l'installation si pas de bdd pour éviter les crashs
        if (!$this->isInstalled()) {
            $this->localeSwitcher->setLocale('fr');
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
     * Indique si la base et ses tables existent ; mémorisé une fois vrai
     * @return bool
     * @throws Exception
     */
    private function isInstalled(): bool
    {
        if (!$this->installed) {
            $this->installed =
                $this->dataBase->check(OptionInstallation::DATABASE_EXIST->value)['success'] &&
                $this->dataBase->isTableExiste();
        }
        return $this->installed;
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
