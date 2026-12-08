<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Données de l'en-tête des pages Twig de l'administration
 */

namespace App\Twig\Extension\Admin\System;

use App\Entity\Admin\System\User;
use App\Service\Api\Admin\Global\Notification\ApiAdminNotificationService;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Attribute\AsTwigFunction;

class HeaderExtension
{
    public function __construct(
        private readonly ApiAdminNotificationService $notificationService,
        private readonly Security $security,
    ) {}

    /**
     * Nombre de notifications non lues de l'utilisateur connecté, pour la pastille de la cloche
     * @return int
     */
    #[AsTwigFunction('getUnreadNotifications')]
    public function getUnreadNotifications(): int
    {
        $user = $this->security->getUser();
        return $user instanceof User ? $this->notificationService->countUnread($user) : 0;
    }
}
