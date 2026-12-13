<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * État d'une traduction de l'interface dans une langue, filtre de la liste des messages
 */

namespace App\Enum\Admin\System\Translation;

use App\Enum\Trait\EnumSlugTrait;

enum TranslationMessageState: string
{
    use EnumSlugTrait;

    /**
     * Sans valeur dans la langue, ni livrée ni modifiée
     */
    case UNTRANSLATED = 'untranslated';

    /**
     * Valeur modifiée depuis le back-office
     */
    case OVERRIDDEN = 'overridden';

    /**
     * Modification d'une clé qui n'existe plus dans les fichiers livrés
     */
    case ORPHAN = 'orphan';
}
