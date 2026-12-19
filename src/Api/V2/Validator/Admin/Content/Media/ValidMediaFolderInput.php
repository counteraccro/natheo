<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Nom et parent d'une création ou d'une modification de dossier de la médiathèque, nom unique dans son parent sans
 * tenir compte de la casse
 */

namespace App\Api\V2\Validator\Admin\Content\Media;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class ValidMediaFolderInput extends Constraint
{
    /**
     * @return string
     */
    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
