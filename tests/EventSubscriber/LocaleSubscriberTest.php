<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Tests du choix de la langue de l'interface par LocaleSubscriber
 */

namespace App\Tests\EventSubscriber;

use App\Enum\Admin\System\Option\SystemOption;
use App\Enum\Admin\System\Option\UserOption;
use App\EventListener\ApiLocaleListener;
use App\EventSubscriber\LocaleSubscriber;
use App\Service\Admin\Option\SystemOptions;
use App\Service\Admin\Option\UserOptions;
use App\Tests\AppWebTestCase;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Translation\LocaleSwitcher;

class LocaleSubscriberTest extends AppWebTestCase
{
    /**
     * @var LocaleSwitcher&MockObject
     */
    private LocaleSwitcher&MockObject $localeSwitcher;

    /**
     * @var Security&Stub
     */
    private Security&Stub $security;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->setSystemOption(SystemOption::DEFAULT_LANGUAGE, 'en');
        $this->localeSwitcher = $this->createMock(LocaleSwitcher::class);
        $this->security = $this->createStub(Security::class);
    }

    /**
     * Utilisateur connecté avec une langue choisie : sa langue est appliquée
     * @return void
     */
    public function testUserLanguage(): void
    {
        $user = $this->createUser();
        $this->setUserOption($user, UserOption::LANGUAGE, 'es');
        $this->security->method('getUser')->willReturn($user);
        $this->localeSwitcher->expects($this->once())->method('setLocale')->with('es');

        $this->createSubscriber()->onKernelController($this->createEvent(new Request()));
    }

    /**
     * Utilisateur connecté sans langue choisie : langue par défaut du site
     * @return void
     */
    public function testUserWithoutLanguageFallsBackToSiteDefault(): void
    {
        $this->security->method('getUser')->willReturn($this->createUser());
        $this->localeSwitcher->expects($this->once())->method('setLocale')->with('en');

        $this->createSubscriber()->onKernelController($this->createEvent(new Request()));
    }

    /**
     * Visiteur anonyme : langue par défaut du site
     * @return void
     */
    public function testAnonymousUsesSiteDefault(): void
    {
        $this->security->method('getUser')->willReturn(null);
        $this->localeSwitcher->expects($this->once())->method('setLocale')->with('en');

        $this->createSubscriber()->onKernelController($this->createEvent(new Request()));
    }

    /**
     * Site non installé : langue de l'adresse
     * @return void
     */
    public function testNotInstalledUsesRequestLocale(): void
    {
        $request = new Request();
        $request->setLocale('es');
        $this->localeSwitcher->expects($this->once())->method('setLocale')->with('es');

        $this->createSubscriber(false)->onKernelController($this->createEvent($request));
    }

    /**
     * Requête de l'API v2 : langue déjà fixée, rien n'est modifié
     * @return void
     */
    public function testApiV2RequestIsIgnored(): void
    {
        $request = new Request();
        $request->attributes->set(ApiLocaleListener::ATTRIBUTE, 'es');
        $this->localeSwitcher->expects($this->never())->method('setLocale');

        $this->createSubscriber()->onKernelController($this->createEvent($request));
    }

    /**
     * Page d'erreur : aucune lecture de la langue du site ou de l'utilisateur
     * @return void
     */
    public function testErrorPageIsIgnored(): void
    {
        $request = new Request();
        $request->attributes->set('exception', new \RuntimeException('base en panne'));
        $this->localeSwitcher->expects($this->never())->method('setLocale');

        $this->createSubscriber()->onKernelController($this->createEvent($request));
    }

    /**
     * @param bool $installed
     * @return LocaleSubscriber
     */
    private function createSubscriber(bool $installed = true): LocaleSubscriber
    {
        return new LocaleSubscriber(
            $this->container->get(UserOptions::class),
            $this->localeSwitcher,
            $this->security,
            $this->container->get(SystemOptions::class),
            $installed,
        );
    }

    /**
     * @param Request $request
     * @return ControllerEvent
     */
    private function createEvent(Request $request): ControllerEvent
    {
        return new ControllerEvent(
            $this->createStub(HttpKernelInterface::class),
            static fn() => null,
            $request,
            HttpKernelInterface::MAIN_REQUEST,
        );
    }
}
