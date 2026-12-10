<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test HeaderExtension : cloche de l'en-tête des pages Twig vers l'écran des notifications, pastille des non lues
 */

namespace App\Tests\Twig\Extension\Admin\System;

use App\Enum\Admin\System\Options\OptionSystem;
use App\Service\Admin\System\OptionSystemService;
use App\Tests\AppWebTestCase;

class HeaderExtensionTest extends AppWebTestCase
{
    private const string BELL = 'nav.navbar a[href="/admin/fr/notifications"]';

    /**
     * Pastille affichée tant qu'une notification de l'utilisateur n'est pas lue
     * @return void
     */
    public function testUnreadBadge(): void
    {
        /** @var OptionSystemService $optionSystemService */
        $optionSystemService = $this->container->get(OptionSystemService::class);
        $optionSystemService->saveValueByKee(OptionSystem::OS_NOTIFICATION->value, '1');
        $quiet = $this->createUserAdmin();
        $this->createNotification($quiet, ['read' => true]);
        $busy = $this->createUserAdmin();
        $this->createNotification($busy, ['read' => false]);

        $this->client->loginUser($quiet, 'admin');
        $this->client->request('GET', $this->router->generate('admin_option-system_change'));
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists(self::BELL);
        $this->assertSelectorNotExists(self::BELL . ' span');

        $this->client->loginUser($busy, 'admin');
        $this->client->request('GET', $this->router->generate('admin_option-system_change'));
        $this->assertSelectorExists(self::BELL . ' span');
    }

    /**
     * Notifications arrêtées sur le site : pas de cloche
     * @return void
     */
    public function testNotificationsOff(): void
    {
        /** @var OptionSystemService $optionSystemService */
        $optionSystemService = $this->container->get(OptionSystemService::class);
        $optionSystemService->saveValueByKee(OptionSystem::OS_NOTIFICATION->value, '0');
        $this->client->loginUser($this->createUserAdmin(), 'admin');

        $this->client->request('GET', $this->router->generate('admin_option-system_change'));
        $this->assertResponseIsSuccessful();
        $this->assertSelectorNotExists(self::BELL);
    }
}
