<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Nom affiché d'un utilisateur sur le site public selon son option name_display
 */

namespace App\Service\Admin\System\User;

use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Option\PersonalDataRender;
use App\Enum\Admin\System\Option\UserOption;

final class PersonalData
{
    /**
     * Nom affiché de $user selon sa préférence d'affichage, null pour un utilisateur supprimé.
     * Une donnée vide est remplacée par la suivante : nom, puis login, puis email
     * @param User|null $user
     * @return string|null
     */
    public static function nameOf(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }
        $render = PersonalDataRender::fromValueOrDefault(
            $user->getOptionUserByKey(UserOption::NAME_DISPLAY->value)?->getValue(),
        );
        return match ($render) {
            PersonalDataRender::NAME => self::name($user),
            PersonalDataRender::LOGIN => self::login($user),
            PersonalDataRender::EMAIL => $user->getEmail(),
            PersonalDataRender::ANONYMOUS => 'Anonyme',
        };
    }

    /**
     * Login de l'utilisateur, son email s'il n'en a pas
     * @param User $user
     * @return string|null
     */
    private static function login(User $user): ?string
    {
        return empty($user->getLogin()) ? $user->getEmail() : $user->getLogin();
    }

    /**
     * Nom et prénom de l'utilisateur, son login s'il n'a ni l'un ni l'autre
     * @param User $user
     * @return string|null
     */
    private static function name(User $user): ?string
    {
        if (empty($user->getFirstname()) && empty($user->getLastname())) {
            return self::login($user);
        }
        return $user->getLastname() . ' ' . $user->getFirstname();
    }
}
