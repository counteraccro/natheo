<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Serveurs de base de données proposés à l'installation
 */

namespace App\Enum\Installation;

use App\Enum\Trait\EnumSlugTrait;

enum DatabaseServer
{
    use EnumSlugTrait;

    /**
     * MySQL et MariaDB
     */
    case MYSQL;

    case POSTGRESQL;

    /**
     * Nom affiché, le même dans toutes les langues
     * @return string
     */
    public function label(): string
    {
        return match ($this) {
            self::MYSQL => 'MySQL / MariaDB',
            self::POSTGRESQL => 'PostgreSQL',
        };
    }

    /**
     * Extension PHP et pilote Doctrine du serveur
     * @return string
     */
    public function driver(): string
    {
        return match ($this) {
            self::MYSQL => 'pdo_mysql',
            self::POSTGRESQL => 'pdo_pgsql',
        };
    }

    /**
     * @return string
     */
    public function charset(): string
    {
        return match ($this) {
            self::MYSQL => 'utf8mb4',
            self::POSTGRESQL => 'utf8',
        };
    }

    /**
     * Noms affichés, indexés par slug
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return array_combine(self::getSlugs(), array_map(fn(self $server) => $server->label(), self::cases()));
    }

    /**
     * Serveurs dont l'extension PHP est chargée
     * @return self[]
     */
    public static function available(): array
    {
        return array_values(array_filter(self::cases(), fn(self $server) => extension_loaded($server->driver())));
    }
}
