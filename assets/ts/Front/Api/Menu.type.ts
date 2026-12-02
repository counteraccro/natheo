/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource Menu de l'API v2
 */
import type { JsonLdResource } from '@/ts/Global/Api/Hydra.type';
import type { PageCategory } from '@/ts/Front/Api/Page.type';

export type MenuPosition = 'header' | 'right' | 'footer' | 'left';

export type MenuType =
  | 'header_side_bar'
  | 'header_menu_deroulant'
  | 'header_menu_deroulant_big_menu'
  | 'header_menu_deroulant_big_menu_2_colonnes'
  | 'header_menu_deroulant_big_menu_3_colonnes'
  | 'header_menu_deroulant_big_menu_4_colonnes'
  | 'left_right_side_bar'
  | 'left_right_side_bar_accordeon'
  | 'footer_colonnes'
  | 'footer_1_row_right'
  | 'footer_1_row_center';

/** Mise en page du sous-menu propre à un élément de premier niveau d'un menu du haut de page */
export type MenuElementLayout = Extract<MenuType, `header_menu_deroulant${string}`>;

export interface MenuElement {
  id: number;
  label: string;
  target: string;
  url: string | null;
  pageSlug: string | null;
  pageCategory: PageCategory | null;
  position: number;
  /** Null pour la mise en page du menu */
  layout: MenuElementLayout | null;
  children: MenuElement[];
}

export interface Menu extends JsonLdResource {
  id: number;
  position: MenuPosition;
  type: MenuType;
  elements: MenuElement[];
}
