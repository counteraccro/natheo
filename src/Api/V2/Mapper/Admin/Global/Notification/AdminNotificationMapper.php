<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Conversion d'une notification en ressource, textes et lien calculés par le service
 */

namespace App\Api\V2\Mapper\Admin\Global\Notification;

use App\Api\V2\Output\Admin\Global\Notification\AdminNotificationLink;
use App\Api\V2\Resource\Admin\Global\Notification\AdminNotification;
use App\Entity\Admin\Notification;
use App\Enum\Admin\Global\Notification\NotificationCategory;
use App\Enum\Admin\Global\Notification\NotificationLevel;

final readonly class AdminNotificationMapper
{
    /**
     * Un niveau ou une catégorie inconnus valent info et admin
     * @param Notification $notification
     * @param string $title
     * @param string $text
     * @param array{module: string|null, id: int|null, href: string|null}|null $link
     * @return AdminNotification
     */
    public function map(Notification $notification, string $title, string $text, ?array $link): AdminNotification
    {
        $resource = new AdminNotification();
        $resource->id = (int) $notification->getId();
        $resource->level = (
            NotificationLevel::tryFrom((int) $notification->getLevel()) ?? NotificationLevel::INFO
        )->getSlug();
        $resource->category = (
            NotificationCategory::tryFrom((string) $notification->getCategory()) ?? NotificationCategory::ADMIN
        )->getSlug();
        $resource->title = $title;
        $resource->text = $text;
        $resource->link =
            $link === null ? null : new AdminNotificationLink($link['module'], $link['id'], $link['href']);
        $resource->read = (bool) $notification->isRead();
        $resource->createdAt = $notification->getCreatedAt()?->format(\DateTimeInterface::ATOM);
        return $resource;
    }
}
