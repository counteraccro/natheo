<?php

declare(strict_types=1);
/**
 * Contrainte d'une nouvelle sauvegarde : nom valide et libre, tables présentes dans la base
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Validator\Admin\Tools\Database;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class ValidDatabaseBackupInput extends Constraint
{
    /**
     * @return string
     */
    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
