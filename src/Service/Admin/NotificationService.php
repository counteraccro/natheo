<?php

declare(strict_types=1);
/**
 * Ajout des notifications aux utilisateurs
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Service\Admin;

use App\Enum\Admin\System\Option\SystemOption;
use App\Entity\Admin\System\User;
use App\Factory\Admin\Global\Notification\NotificationFactory;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class NotificationService extends AppAdminService
{
    /**
     * Permet d'ajouter une notification
     * @param User $user
     * @param string $key
     * @param array $params
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function add(User $user, string $key, array $params): void
    {
        $systemOptions = $this->getSystemOptions();
        if (!$systemOptions->bool(SystemOption::NOTIFICATIONS_ENABLED)) {
            return;
        }

        $notificationFactory = new NotificationFactory($user);
        $user = $notificationFactory->addNotification($key, $params)->getUser();
        $this->save($user);
    }

    /**
     * Création d'une notification pour une fixtures
     * @param User $user
     * @param string $key
     * @param array $params
     * @return User
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function addForFixture(User $user, string $key, array $params): User
    {
        $systemOptions = $this->getSystemOptions();
        if (!$systemOptions->bool(SystemOption::NOTIFICATIONS_ENABLED)) {
            return $user;
        }

        $notificationFactory = new NotificationFactory($user);
        return $notificationFactory->addNotification($key, $params)->getUser();
    }
}
