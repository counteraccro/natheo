<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Décision envoyée sur la validation d'une page
 */

namespace App\Enum\Admin\Content\Page;

use App\Enum\Trait\EnumSlugTrait;

enum PageValidationDecision: int
{
    use EnumSlugTrait;

    /**
     * Soumission de la page à la validation
     */
    case SUBMIT = 1;

    /**
     * Retrait de la soumission en cours
     */
    case WITHDRAW = 2;

    /**
     * Validation et publication de la page
     */
    case APPROVE = 3;

    /**
     * Refus, avec un motif facultatif
     */
    case REFUSE = 4;
}
