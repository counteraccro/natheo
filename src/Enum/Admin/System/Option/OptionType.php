<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Type de valeur d'une option, qui décide de sa validation et du champ affiché
 */

namespace App\Enum\Admin\System\Option;

use App\Enum\Trait\EnumSlugTrait;

enum OptionType: string
{
    use EnumSlugTrait;

    case TEXT = 'text';

    case TEXTAREA = 'textarea';

    /**
     * Code HTML ou JavaScript, affiché en police à chasse fixe
     */
    case CODE = 'code';

    case URL = 'url';

    case EMAIL = 'email';

    case BOOLEAN = 'boolean';

    /**
     * Une valeur parmi les choix de la définition
     */
    case CHOICE = 'choice';

    /**
     * Date ISO 8601 posée par une action, jamais saisie
     */
    case DATETIME = 'datetime';
}
