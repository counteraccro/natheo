<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Langue parmi celles du site (app.supported_locales), null accepté
 */

namespace App\Api\V2\Validator;

use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class SupportedLocale extends Constraint
{
    /**
     * @param TranslatableMessage $message message qui reçoit le paramètre {locale}
     * @param array|null $groups
     * @param mixed $payload
     */
    public function __construct(
        public readonly TranslatableMessage $message,
        ?array $groups = null,
        mixed $payload = null,
    ) {
        parent::__construct(null, $groups, $payload);
    }
}
