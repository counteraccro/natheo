<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Adresse email, noms et rôle d'une création ou d'une modification d'utilisateur, adresse unique sans tenir compte
 * de la casse
 */

namespace App\Api\V2\Validator\Admin\System\User;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class ValidUserInput extends Constraint
{
    /**
     * @return string
     */
    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
