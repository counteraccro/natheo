<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture d'une notification de l'utilisateur de la session
 */

namespace App\Api\V2\State\Provider\Admin\Global\Notification;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Mapper\Admin\Global\Notification\AdminNotificationMapper;
use App\Api\V2\Resource\Admin\Global\Notification\AdminNotification;
use App\Api\V2\Security\CurrentUserResolver;
use App\Entity\Admin\Notification;
use App\Service\Api\Admin\Global\Notification\ApiAdminNotificationService;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminNotification>
 */
final readonly class AdminNotificationProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminNotificationService $notificationService,
        private CurrentUserResolver $currentUserResolver,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminNotification
     * @throws NotFoundException
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminNotification
    {
        return $this->map($this->find($uriVariables));
    }

    /**
     * Notification de l'adresse, introuvable quand elle appartient à un autre utilisateur
     * @param array $uriVariables
     * @return Notification
     * @throws NotFoundException
     */
    public function find(array $uriVariables): Notification
    {
        return $this->notificationService->find(
            $this->currentUserResolver->requireSession()->getUser(),
            (int) ($uriVariables['id'] ?? 0),
        ) ??
            throw new NotFoundException(
                $this->translator->trans('notification.error.not_found', domain: 'notification'),
            );
    }

    /**
     * Ressource d'une notification, partagée avec la liste et les processors
     * @param Notification $notification
     * @return AdminNotification
     */
    public function map(Notification $notification): AdminNotification
    {
        [$title, $text] = $this->notificationService->getTexts($notification);
        return (new AdminNotificationMapper())->map(
            $notification,
            $title,
            $text,
            $this->notificationService->getLink($notification),
        );
    }
}
