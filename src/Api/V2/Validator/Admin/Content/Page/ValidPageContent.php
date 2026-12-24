<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Contrainte du contenu d'une page en écriture : traductions, slugs, blocs, menus, image d'en-tête
 */

namespace App\Api\V2\Validator\Admin\Content\Page;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class ValidPageContent extends Constraint
{
    /**
     * @return string
     */
    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
