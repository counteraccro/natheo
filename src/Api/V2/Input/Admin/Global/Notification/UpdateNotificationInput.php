<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Notification marquée lue ou non lue
 */

namespace App\Api\V2\Input\Admin\Global\Notification;

use Symfony\Component\Validator\Constraints as Assert;

final class UpdateNotificationInput
{
    #[Assert\NotNull]
    public ?bool $read = null;
}
