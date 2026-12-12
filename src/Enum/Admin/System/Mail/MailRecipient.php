<?php

declare(strict_types=1);
/**
 * Destinataires d'un email
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Enum\Admin\System\Mail;

use App\Enum\Trait\EnumSlugTrait;

enum MailRecipient: string
{
    use EnumSlugTrait;

    /**
     * Le compte concerné par l'email
     */
    case USER = 'user';

    /**
     * Les super administrateurs
     */
    case SUPER_ADMINS = 'super_admins';
}
