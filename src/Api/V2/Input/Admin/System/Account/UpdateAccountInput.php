<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Données de modification du compte de l'utilisateur, un champ absent restant inchangé
 */

namespace App\Api\V2\Input\Admin\System\Account;

use App\Api\V2\Validator\Admin\System\Account\ValidAccountInput;

#[ValidAccountInput]
final class UpdateAccountInput
{
    /**
     * Vide, il reprend le début de l'adresse email
     */
    public ?string $login = null;

    public ?string $firstname = null;

    public ?string $lastname = null;

    public ?string $description = null;

    /**
     * true seulement : désactive le compte
     */
    public ?bool $disabled = null;
}
