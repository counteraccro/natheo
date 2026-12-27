/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressources de la médiathèque de l'API v2 (GET /admin/medias, /admin/media_folders, /admin/media_usages)
 */
import type { ScreenAuthor } from '@/ts/Admin/Screen/Screen.type';

export type AdminMediaType = 'img' | 'file' | 'video';

export interface AdminMediaPermissions {
  edit: boolean;
  disable: boolean;
  delete: boolean;
}

/** Dossier du chemin d'un média ou d'un dossier, de la racine vers lui */
export interface AdminMediaFolderPathItem {
  id: number;
  name: string;
}

export interface AdminMediaTranslation {
  locale: string;
  title: string | null;
  alt: string | null;
}

export interface AdminMedia {
  '@id'?: string;
  id: number;
  /** Nom du fichier envoyé, repris au téléchargement */
  name: string;
  /** Titre dans la langue de contenu */
  title: string;
  alt: string | null;
  type: AdminMediaType;
  mimeType: string;
  extension: string;
  /** Poids en octets */
  size: number;
  width: number | null;
  height: number | null;
  /** Durée d'une vidéo, en secondes */
  duration: number | null;
  /** null à la corbeille */
  url: string | null;
  thumbnailUrl: string | null;
  /** Image de 1600 px de côté au plus, null si l'original suffit */
  mediumUrl: string | null;
  folderPath: AdminMediaFolderPathItem[];
  trashed: boolean;
  trashedAt: string | null;
  usageCount: number;
  /** Lecture d'un élément seulement */
  translations?: AdminMediaTranslation[];
  author: ScreenAuthor | null;
  createdAt: string | null;
  updatedAt: string | null;
  permissions: AdminMediaPermissions;
}

export interface AdminMediaFolder {
  '@id'?: string;
  id: number;
  name: string;
  /** Dossiers parents, de la racine au parent direct */
  folderPath: AdminMediaFolderPathItem[];
  trashed: boolean;
  trashedAt: string | null;
  /** Médias du sous-arbre et leur poids */
  mediaCount: number;
  size: number;
  /** Sous-dossiers directs */
  folderCount: number;
  /** Trois dernières miniatures du sous-arbre */
  previewUrls: string[];
  author: ScreenAuthor | null;
  createdAt: string | null;
  updatedAt: string | null;
  permissions: AdminMediaPermissions;
}

export type AdminMediaUsageType = 'page_header' | 'page_text' | 'page_draft' | 'faq_text' | 'carousel';

/** Page, FAQ ou carrousel qui affiche un média */
export interface AdminMediaUsage {
  type: AdminMediaUsageType;
  /** Identifiant de la page, de la FAQ ou du carrousel */
  id: number;
  title: string | null;
}

/** GET /admin/media_library : totaux de la médiathèque */
export interface AdminMediaLibrary {
  /** Médias hors corbeille, dossiers compris */
  mediaCount: number;
  /** Poids de ces médias, en octets */
  size: number;
  /** Médias et dossiers jetés eux-mêmes */
  trashCount: number;
}
