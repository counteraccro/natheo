<?php

declare(strict_types=1);
/**
 * Contrainte d'une requête du gestionnaire SQL : lecture seule, une instruction
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Validator\Admin\Tools\SqlQuery;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class ValidSqlQueryInput extends Constraint
{
    /**
     * @return string
     */
    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
