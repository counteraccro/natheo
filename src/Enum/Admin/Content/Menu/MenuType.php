<?php

declare(strict_types=1);
/**
 * Enum sur les types de menu
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Enum\Admin\Content\Menu;

use App\Enum\Trait\EnumSlugTrait;

enum MenuType: int
{
    use EnumSlugTrait;

    /**
     * Menu header de type side bar
     * @var integer
     */
    case HEADER_SIDE_BAR = 1;

    /**
     * Menu header de type menu déroulant
     * @var integer
     */
    case HEADER_MENU_DEROULANT = 2;

    /**
     * Menu header de type menu déroulant, big menu
     * @var integer
     */
    case HEADER_MENU_DEROULANT_BIG_MENU = 3;

    /**
     * Menu header de type menu déroulant, big menu 2 colonnes
     * @var integer
     */
    case HEADER_MENU_DEROULANT_BIG_MENU_2_COLONNES = 4;

    /**
     * Menu header de type menu déroulant, big menu 3 colonnes
     * @var integer
     */
    case HEADER_MENU_DEROULANT_BIG_MENU_3_COLONNES = 5;

    /**
     * Menu header de type menu déroulant, big menu 4 colonnes
     * @var integer
     */
    case HEADER_MENU_DEROULANT_BIG_MENU_4_COLONNES = 6;

    /**
     * Menu gauche - droite side-bar
     * @var integer
     */
    case LEFT_RIGHT_SIDE_BAR = 11;

    /**
     * Menu gauche - droite side-bar accordéon
     * @var integer
     */
    case LEFT_RIGHT_SIDE_BAR_ACCORDEON = 12;

    /**
     * Menu footer 4 colonnes
     * @var integer
     */
    case FOOTER_COLONNES = 16;

    /**
     * Menu footer 1 ligne à droite
     * @var integer
     */
    case FOOTER_1_ROW_RIGHT = 17;

    /**
     * Menu footer 1 ligne centrée
     * @var integer
     */
    case FOOTER_1_ROW_CENTER = 18;

    /**
     * Mises en page de sous-menu possibles pour un élément de premier niveau d'un menu du haut de page ; le menu
     * entier en a une parmi elles pour que le choix par élément s'applique
     * @return self[]
     */
    public static function getElementLayouts(): array
    {
        return [
            self::HEADER_MENU_DEROULANT,
            self::HEADER_MENU_DEROULANT_BIG_MENU,
            self::HEADER_MENU_DEROULANT_BIG_MENU_2_COLONNES,
            self::HEADER_MENU_DEROULANT_BIG_MENU_3_COLONNES,
            self::HEADER_MENU_DEROULANT_BIG_MENU_4_COLONNES,
        ];
    }

    /**
     * Slugs de getElementLayouts()
     * @return string[]
     */
    public static function getElementLayoutSlugs(): array
    {
        return array_map(fn(self $type) => $type->getSlug(), self::getElementLayouts());
    }
}
