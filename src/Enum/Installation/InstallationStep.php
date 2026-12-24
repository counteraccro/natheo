<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Étapes de l'installation, dans leur ordre d'exécution
 */

namespace App\Enum\Installation;

use App\Enum\Trait\EnumSlugTrait;

enum InstallationStep
{
    use EnumSlugTrait;

    case CONFIGURATION;
    case SCHEMA;
    case DATA;

    /**
     * Contenu de démonstration, facultatif
     */
    case DEMO;

    case FINISH;

    /**
     * Étapes à terminer avant celle-ci
     * @return self[]
     */
    public function requires(): array
    {
        return match ($this) {
            self::CONFIGURATION => [],
            self::SCHEMA => [self::CONFIGURATION],
            self::DATA => [self::CONFIGURATION, self::SCHEMA],
            self::DEMO, self::FINISH => [self::CONFIGURATION, self::SCHEMA, self::DATA],
        };
    }
}
