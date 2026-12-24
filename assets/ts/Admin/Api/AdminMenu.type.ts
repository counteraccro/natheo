/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressources AdminMenu, AdminMenuElement et AdminMenuDefaultCount de l'API v2 (GET /admin/menus)
 */
import type { ScreenAuthor } from '@/ts/Admin/Screen/Screen.type';
import type { MenuElementLayout, MenuPosition, MenuType } from '@/ts/Front/Api/Menu.type';
import type {
  AdminPageMenu,
  AdminPageMenuLock,
  AdminPagePermissions,
  AdminPageStatus,
  AdminPageTranslation,
} from '@/ts/Admin/Api/AdminPage.type';

/** Valeurs de MenuLinkTarget */
export type MenuLinkTarget = '_self' | '_blank';

export interface AdminMenuPermissions {
  edit: boolean;
  disable: boolean;
  delete: boolean;
}

/** Page qui affiche le menu */
export interface AdminMenuPage {
  id: number;
  title: string;
  status: AdminPageStatus;
  disabled: boolean;
  permissions: AdminPagePermissions;
  /** Null quand l'utilisateur peut détacher la page */
  menuLock: AdminPageMenuLock | null;
}

/** Page vers laquelle mène un élément */
export interface AdminMenuElementPage {
  id: number;
  title: string;
  status: AdminPageStatus;
  disabled: boolean;
  /** Slug de PageCategory */
  category: string;
  translations: AdminPageTranslation[];
}

/** Destination d'un élément : page du site, lien externe par langue ou aucun lien (titre de ses sous-éléments) */
export type AdminMenuElementLink = 'page' | 'url' | 'none';

export interface AdminMenuElementTranslation {
  locale: string;
  label: string;
  /** Lien externe, null quand l'élément ne mène pas à un lien externe */
  url: string | null;
}

/** Élément de l'arbre d'un menu */
export interface AdminMenuTreeElement {
  '@id': string;
  id: number;
  position: number;
  disabled: boolean;
  target: MenuLinkTarget;
  /** Mise en page du sous-menu, null pour celle du menu */
  layout: MenuElementLayout | null;
  link: AdminMenuElementLink;
  /** Libellé dans la langue de contenu */
  label: string;
  translations: AdminMenuElementTranslation[];
  page: AdminMenuElementPage | null;
  /** ETag de l'élément */
  version: string | null;
  children: AdminMenuTreeElement[];
}

/** Élément lu seul (GET /admin/menu_elements/{id}), modifié dans la ligne ouverte de l'arbre */
export interface AdminMenuElement extends Omit<AdminMenuTreeElement, 'version' | 'children'> {
  /** IRI du menu */
  menu?: string;
  /** IRI du parent, null au premier niveau */
  parent?: string | null;
  permissions?: AdminMenuPermissions;
}

/** Page retirée d'un autre menu de la même position par l'enregistrement */
export interface AdminMenuMovedPage {
  id: number;
  title: string;
  /** Menu que la page a quitté */
  menu: AdminPageMenu;
}

export interface AdminMenu {
  id: number;
  name: string;
  position: MenuPosition;
  type: MenuType;
  defaultMenu: boolean;
  disabled: boolean;
  elementCount: number;
  pageCount: number;
  author: ScreenAuthor | null;
  createdAt: string | null;
  updatedAt: string | null;
  permissions: AdminMenuPermissions;
  /** Lecture d'un élément seulement */
  pages?: AdminMenuPage[];
  /** Lecture d'un élément seulement */
  elements?: AdminMenuTreeElement[];
  /** Réponse d'une modification seulement */
  movedPages?: AdminMenuMovedPage[];
}

/** Nombre de menus par défaut actifs d'une position */
export interface AdminMenuDefaultCount {
  position: MenuPosition;
  count: number;
}
