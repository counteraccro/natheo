<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Statistiques du site affichées par le tableau de bord, dans l'ordre des tuiles
 */

namespace App\Enum\Admin\Global\Dashboard;

use App\Enum\Admin\Module\CoreModuleId;
use App\Enum\Trait\EnumSlugTrait;

enum SiteStatistic
{
    use EnumSlugTrait;

    case PUBLISHED_PAGES;

    case PAGE_READS;

    case VALIDATED_COMMENTS;

    case PENDING_COMMENTS;

    case USERS;

    /**
     * Module du back-office que l'utilisateur doit voir pour lire la statistique
     * @return CoreModuleId
     */
    public function getModule(): CoreModuleId
    {
        return match ($this) {
            self::PUBLISHED_PAGES, self::PAGE_READS => CoreModuleId::PAGE,
            self::VALIDATED_COMMENTS, self::PENDING_COMMENTS => CoreModuleId::COMMENT,
            self::USERS => CoreModuleId::USER,
        };
    }
}
