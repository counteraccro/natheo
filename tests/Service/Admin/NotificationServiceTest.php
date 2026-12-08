<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * test service notification
 */

namespace App\Tests\Service\Admin;

use App\Enum\Admin\Global\Notification\NotificationKeyConfig;
use App\Enum\Admin\Global\Notification\Notification as NotificationEnum;
use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Options\OptionSystem;
use App\Service\Admin\NotificationService;
use App\Service\Admin\System\OptionSystemService;
use App\Tests\AppWebTestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class NotificationServiceTest extends AppWebTestCase
{
    /**
     * @var NotificationService
     */
    private NotificationService $notificationService;

    public function setUp(): void
    {
        parent::setUp();
        $this->notificationService = $this->container->get(NotificationService::class);
    }

    /**
     * Test méthode add
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testAdd(): void
    {
        $user = $this->createUser();

        $optionSystemService = $this->container->get(OptionSystemService::class);
        $optionSystemService->saveValueByKee(OptionSystem::OS_NOTIFICATION->value, '0');

        $this->notificationService->add($user, NotificationEnum::SELF_DELETE->value, [
            'login' => $user->getLogin(),
        ]);

        $user = $this->notificationService->findOneById(User::class, $user->getId());
        $this->assertCount(0, $user->getNotifications());

        $optionSystemService->saveValueByKee(OptionSystem::OS_NOTIFICATION->value, '1');

        $this->notificationService->add($user, NotificationEnum::SELF_DELETE->value, [
            'login' => $user->getLogin(),
        ]);
        $user = $this->notificationService->findOneById(User::class, $user->getId());
        $this->assertCount(1, $user->getNotifications());
        $notification = $user->getNotifications()->first();

        $tab = NotificationEnum::getNotification(NotificationEnum::SELF_DELETE->value);
        $this->assertEquals($tab[NotificationKeyConfig::TITLE->value], $notification->getTitle());
        $this->assertEquals($tab[NotificationKeyConfig::CONTENT->value], $notification->getContent());
        $this->assertEquals($tab[NotificationKeyConfig::LEVEL->value], $notification->getLevel());
    }

    /**
     * Test méthode addForFixture()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testAddForFixture(): void
    {
        $user = $this->createUser();

        $optionSystemService = $this->container->get(OptionSystemService::class);
        $optionSystemService->saveValueByKee(OptionSystem::OS_NOTIFICATION->value, '0');
        $user = $this->notificationService->addForFixture($user, NotificationEnum::SELF_DISABLED->value, [
            'login' => $user->getLogin(),
        ]);
        $this->assertCount(0, $user->getNotifications());

        $optionSystemService->saveValueByKee(OptionSystem::OS_NOTIFICATION->value, '1');
        $user = $this->notificationService->addForFixture($user, NotificationEnum::SELF_DISABLED->value, [
            'login' => $user->getLogin(),
        ]);
        $this->assertCount(1, $user->getNotifications());

        $notification = $user->getNotifications()->first();

        $tab = NotificationEnum::getNotification(NotificationEnum::SELF_DISABLED->value);
        $this->assertEquals($tab[NotificationKeyConfig::TITLE->value], $notification->getTitle());
        $this->assertEquals($tab[NotificationKeyConfig::CONTENT->value], $notification->getContent());
        $this->assertEquals($tab[NotificationKeyConfig::LEVEL->value], $notification->getLevel());
    }
}
