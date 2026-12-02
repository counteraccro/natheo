<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Raison pour laquelle l'utilisateur ne peut pas changer les menus d'une page
 */

namespace App\Enum\Admin\Content\Menu;

use App\Enum\Trait\EnumSlugTrait;

enum MenuPageLock: int
{
    use EnumSlugTrait;

    /**
     * Page que l'utilisateur ne peut pas modifier
     * @var int
     */
    case FORBIDDEN = 1;

    /**
     * Page archivée, réservée à un administrateur
     * @var int
     */
    case ARCHIVED = 2;

    /**
     * Page en attente de validation, réservée à un administrateur
     * @var int
     */
    case PENDING = 3;

    /**
     * Page en ligne alors que la validation des pages est active, réservée à un administrateur
     * @var int
     */
    case VALIDATION = 4;

    /**
     * Clé de traduction du refus, domaine menu
     * @return string
     */
    public function getErrorKey(): string
    {
        return match ($this) {
            self::FORBIDDEN => 'menu.error.page_forbidden',
            self::ARCHIVED => 'menu.error.page_archived',
            self::PENDING => 'menu.error.page_pending',
            self::VALIDATION => 'menu.error.page_validation',
        };
    }
}
