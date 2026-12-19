<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Actions du journal propres aux tokens d'API
 */

namespace App\Enum\Admin\System\ApiToken;

enum ApiTokenLogAction: string
{
    case REGENERATE = 'regenerate';
}
