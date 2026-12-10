<?php

declare(strict_types=1);
/**
 * Rôles des tokens API
 * @author Gourdon Aymeric
 * @version 1.1
 */

namespace App\Enum\Admin\System\ApiToken;

use App\Enum\Trait\EnumSlugTrait;

enum ApiTokenRole: string
{
    use EnumSlugTrait;

    case READ = 'ROLE_READ_API';

    case WRITE = 'ROLE_WRITE_API';

    case ADMIN = 'ROLE_ADMIN_API';
}
