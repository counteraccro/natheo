/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Positions d'un menu sur la page et types de chaque position (MenuPosition::getTypes()), avec leurs libellés
 */
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import type { MenuElementLayout, MenuPosition, MenuType } from '@/ts/Front/Api/Menu.type';

export interface MenuTypeDefinition {
  value: MenuType;
  /** Clé de traduction */
  label: string;
}

export interface MenuPositionDefinition {
  value: MenuPosition;
  /** Clé de traduction */
  label: string;
  /** Types possibles, le premier proposé par défaut */
  types: MenuTypeDefinition[];
}

/** Mises en page de sous-menu d'un élément de premier niveau, aussi types du menu qui admettent ce choix */
export const MENU_ELEMENT_LAYOUTS: (MenuTypeDefinition & { value: MenuElementLayout })[] = [
  { value: 'header_menu_deroulant', label: t('menu.type.header_menu_deroulant') },
  { value: 'header_menu_deroulant_big_menu', label: t('menu.type.header_menu_deroulant_big_menu') },
  {
    value: 'header_menu_deroulant_big_menu_2_colonnes',
    label: t('menu.type.header_menu_deroulant_big_menu_2_colonnes'),
  },
  {
    value: 'header_menu_deroulant_big_menu_3_colonnes',
    label: t('menu.type.header_menu_deroulant_big_menu_3_colonnes'),
  },
  {
    value: 'header_menu_deroulant_big_menu_4_colonnes',
    label: t('menu.type.header_menu_deroulant_big_menu_4_colonnes'),
  },
];

const SIDE_TYPES: MenuTypeDefinition[] = [
  { value: 'left_right_side_bar', label: t('menu.type.left_right_side_bar') },
  { value: 'left_right_side_bar_accordeon', label: t('menu.type.left_right_side_bar_accordeon') },
];

/** Positions dans l'ordre de l'écran */
export const MENU_POSITIONS: MenuPositionDefinition[] = [
  {
    value: 'header',
    label: t('menu.position.header'),
    types: [...MENU_ELEMENT_LAYOUTS, { value: 'header_side_bar', label: t('menu.type.header_side_bar') }],
  },
  { value: 'left', label: t('menu.position.left'), types: SIDE_TYPES },
  { value: 'right', label: t('menu.position.right'), types: SIDE_TYPES },
  {
    value: 'footer',
    label: t('menu.position.footer'),
    types: [
      { value: 'footer_colonnes', label: t('menu.type.footer_colonnes') },
      { value: 'footer_1_row_right', label: t('menu.type.footer_1_row_right') },
      { value: 'footer_1_row_center', label: t('menu.type.footer_1_row_center') },
    ],
  },
];

/**
 * Position d'un slug, le haut de page pour un slug inconnu
 * @param slug
 */
export function menuPosition(slug: string): MenuPositionDefinition {
  return MENU_POSITIONS.find((position) => position.value === slug) ?? MENU_POSITIONS[0];
}

/**
 * Type gardé au changement de position : le même s'il existe à la nouvelle position, son premier type sinon
 * @param position nouvelle position
 * @param type type choisi
 */
export function menuTypeFor(position: string, type: string): MenuType {
  const types = menuPosition(position).types;
  return (types.find((candidate) => candidate.value === type) ?? types[0]).value;
}

/**
 * Libellé d'un type (clé de traduction), le slug pour un type inconnu
 * @param type
 */
export function menuTypeLabel(type: string): string {
  for (const position of MENU_POSITIONS) {
    const found = position.types.find((candidate) => candidate.value === type);
    if (found) return found.label;
  }
  return type;
}

/**
 * Vrai quand les éléments de premier niveau d'un menu de ce type choisissent leur mise en page de sous-menu
 * @param type type du menu
 */
export function allowsElementLayout(type: string | undefined): boolean {
  return MENU_ELEMENT_LAYOUTS.some((layout) => layout.value === type);
}
