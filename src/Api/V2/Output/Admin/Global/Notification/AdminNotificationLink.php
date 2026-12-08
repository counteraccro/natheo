<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lien d'une notification : élément d'un module (module et id) ou adresse du site (href)
 */

namespace App\Api\V2\Output\Admin\Global\Notification;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminNotificationLink
{
    public const string GROUP = 'admin_notification_link:read';

    /**
     * @param string|null $module identifiant du module de l'élément
     * @param int|null $id identifiant de l'élément dans son module
     * @param string|null $href adresse relative au site, sans module
     */
    public function __construct(
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public ?string $module,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public ?int $id,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public ?string $href,
    ) {}
}
