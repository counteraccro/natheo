<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Nouvelle valeur d'une option de l'utilisateur
 */

namespace App\Api\V2\Input\Admin\System\UserOption;

use App\Api\V2\Validator\Admin\System\UserOption\ValidUserOptionInput;

#[ValidUserOptionInput]
final class UpdateUserOptionInput
{
    /**
     * Valeur parmi celles de l'option, booléen pour une option oui / non
     */
    public bool|string|null $value = null;
}
