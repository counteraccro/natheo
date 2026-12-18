<?php

declare(strict_types=1);
/**
 * Variables d'environnement écrites dans .env.local
 * @author Gourdon Aymeric
 * @version 1.1
 */

namespace App\Enum\Installation;

enum KeyEnv: string
{
    case DATABASE_URL = 'DATABASE_URL';

    case APP_SECRET = 'APP_SECRET';

    case APP_ENV = 'APP_ENV';

    case NATHEO_DBNAME = 'NATHEO_DBNAME';

    /**
     * 1 quand le site est installé
     */
    case NATHEO_INSTALLED = 'NATHEO_INSTALLED';
}
