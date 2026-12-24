<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Résultat du test des accès à la base de données
 */

namespace App\Enum\Installation;

use App\Enum\Trait\EnumSlugTrait;
use Symfony\Component\Translation\TranslatableMessage;
use function Symfony\Component\Translation\t;

enum DatabaseStatus
{
    use EnumSlugTrait;

    case TO_CREATE;
    case EMPTY;

    /**
     * Tables d'une installation interrompue, reprise avec son jeton
     */
    case RESUMABLE;

    case NOT_EMPTY;
    case CREDENTIALS_REFUSED;
    case FORBIDDEN;
    case UNREACHABLE;
    case ERROR;

    /**
     * Vrai si l'installation peut utiliser la base
     * @return bool
     */
    public function isUsable(): bool
    {
        return in_array($this, [self::TO_CREATE, self::EMPTY, self::RESUMABLE], true);
    }

    /**
     * @param string $name nom de la base
     * @return TranslatableMessage
     */
    public function message(string $name): TranslatableMessage
    {
        $parameters = ['name' => $name];
        return match ($this) {
            self::TO_CREATE => t('installation.database_status.to_create', $parameters, 'installation'),
            self::EMPTY => t('installation.database_status.empty', $parameters, 'installation'),
            self::RESUMABLE => t('installation.database_status.resumable', $parameters, 'installation'),
            self::NOT_EMPTY => t('installation.database_status.not_empty', $parameters, 'installation'),
            self::CREDENTIALS_REFUSED => t('installation.database_status.credentials_refused', [], 'installation'),
            self::FORBIDDEN => t('installation.database_status.forbidden', $parameters, 'installation'),
            self::UNREACHABLE => t('installation.database_status.unreachable', [], 'installation'),
            self::ERROR => t('installation.database_status.error', [], 'installation'),
        };
    }
}
