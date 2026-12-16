<?php

declare(strict_types=1);
/**
 * Système de base de données de la connexion Doctrine
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Enum\Admin\System\Information;

use App\Enum\Trait\EnumSlugTrait;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;

enum DatabasePlatform
{
    use EnumSlugTrait;

    case MYSQL;
    case MARIADB;
    case POSTGRESQL;

    /**
     * Système d'une plateforme DBAL ; MariaDBPlatform hérite de MySQLPlatform, d'où son test en premier
     * @param AbstractPlatform $platform
     * @return self
     */
    public static function fromPlatform(AbstractPlatform $platform): self
    {
        return match (true) {
            $platform instanceof MariaDBPlatform => self::MARIADB,
            $platform instanceof PostgreSQLPlatform => self::POSTGRESQL,
            default => self::MYSQL,
        };
    }
}
