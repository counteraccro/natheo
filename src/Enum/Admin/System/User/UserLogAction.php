<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Actions du journal propres aux utilisateurs
 */

namespace App\Enum\Admin\System\User;

enum UserLogAction: string
{
    case ANONYMIZE = 'anonymize';

    case RESET_PASSWORD = 'reset_password';
}
