/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource AdminPage de l'API v2 (GET /admin/pages), résumé lu par les menus
 */
/** Slugs de PageStatus */
export type AdminPageStatus = 'publish' | 'draft' | 'archived';

/** Slugs de PageValidationStatus */
export type AdminPageValidationStatus = 'none' | 'pending' | 'refused';

/** Droits de l'utilisateur sur une page */
export interface AdminPagePermissions {
  edit: boolean;
  disable: boolean;
  delete: boolean;
}

export interface AdminPageTranslation {
  locale: string;
  title: string;
  slug: string;
}

/** Menu affiché par une page */
export interface AdminPageMenu {
  id: number;
  name: string;
  /** Slug de MenuPosition */
  position: string;
}

export interface AdminPage {
  id: number;
  /** Titre dans la langue de contenu */
  title: string;
  status: AdminPageStatus;
  disabled: boolean;
  validationStatus: AdminPageValidationStatus;
  /** Slug de PageCategory */
  category: string;
  translations: AdminPageTranslation[];
  menus: AdminPageMenu[];
  updatedAt: string | null;
  permissions: AdminPagePermissions;
}
