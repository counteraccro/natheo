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
use App\Service\Global\Database\DataBase;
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
     * @var DataBase&Stub
     */
    private DataBase&Stub $dataBase;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->setSystemOption(SystemOption::DEFAULT_LANGUAGE, 'en');
        $this->localeSwitcher = $this->createMock(LocaleSwitcher::class);
        $this->security = $this->createStub(Security::class);
        $this->dataBase = $this->createStub(DataBase::class);
        $this->dataBase->method('check')->willReturn(['success' => true]);
        $this->dataBase->method('isTableExiste')->willReturn(true);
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
     * Base absente : français pendant l'installation
     * @return void
     */
    public function testNotInstalledUsesFrench(): void
    {
        $this->dataBase = $this->createStub(DataBase::class);
        $this->dataBase->method('check')->willReturn(['success' => false]);
        $this->localeSwitcher->expects($this->once())->method('setLocale')->with('fr');

        $this->createSubscriber()->onKernelController($this->createEvent(new Request()));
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
     * @return LocaleSubscriber
     */
    private function createSubscriber(): LocaleSubscriber
    {
        return new LocaleSubscriber(
            $this->container->get(UserOptions::class),
            $this->localeSwitcher,
            $this->security,
            $this->container->get(SystemOptions::class),
            $this->dataBase,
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
