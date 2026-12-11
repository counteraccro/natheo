<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Donnée affichée à la place du nom d'un utilisateur sur le site public (option name_display)
 */

namespace App\Enum\Admin\System\Option;

enum PersonalDataRender: string
{
    case NAME = 'name';

    case LOGIN = 'login';

    case EMAIL = 'email';

    case ANONYMOUS = 'anonymous';

    /**
     * Affichage d'un utilisateur qui n'a pas choisi
     * @return self
     */
    public static function default(): self
    {
        return self::EMAIL;
    }

    /**
     * Affichage de la valeur, affichage par défaut si elle est inconnue
     * @param string|null $value
     * @return self
     */
    public static function fromValueOrDefault(?string $value): self
    {
        return self::tryFrom((string) $value) ?? self::default();
    }
}
