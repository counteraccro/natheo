<?php

declare(strict_types=1);
/**
 * Class pour la génération des traductions pour les scripts vue pour User
 * @author Gourdon Aymeric
 * @version 1.1
 */
namespace App\Translation\Admin\System;

use App\Translation\AppTranslate;

class UserTranslate extends AppTranslate
{
    /**
     * Renvoi les traductions pour le changement de mot de passe
     * @return array
     */
    public function getTranslateChangePassword(): array
    {
        return [
            'password_current' => $this->translator->trans(
                'user.change_password.input.password_current',
                domain: 'user',
            ),
            'password' => $this->translator->trans('user.change_password.input.password_1', domain: 'user'),
            'password_2' => $this->translator->trans('user.change_password.input.password_2', domain: 'user'),
            'force' => $this->translator->trans('user.change_password.force', domain: 'user'),
            'btn_submit' => $this->translator->trans('user.change_password.button.submit', domain: 'user'),
            'force_nb_character' => $this->translator->trans('user.change_password.force_nb_character', domain: 'user'),
            'force_majuscule' => $this->translator->trans('user.change_password.force_uppercase', domain: 'user'),
            'force_minuscule' => $this->translator->trans('user.change_password.force_lowercase', domain: 'user'),
            'force_chiffre' => $this->translator->trans('user.change_password.force_digit', domain: 'user'),
            'force_character_spe' => $this->translator->trans(
                'user.change_password.force_character_special',
                domain: 'user',
            ),
            'error_password_2' => $this->translator->trans('user.error.password_2', domain: 'user'),
        ];
    }
}
