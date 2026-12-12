<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Mot de passe conforme à la politique du site, une violation par règle manquante
 */

namespace App\Api\V2\Validator\System\User;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class PasswordPolicy extends Constraint {}
