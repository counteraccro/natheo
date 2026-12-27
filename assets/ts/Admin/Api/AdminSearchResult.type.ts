/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource AdminSearchResult de l'API v2 (/admin/search_results)
 */
import type { ScreenAuthor } from '@/ts/Admin/Screen/Screen.type';

/** Slugs de GlobalSearchEntity, identifiants des modules cherchés */
export type AdminSearchType = 'page' | 'menu' | 'faq' | 'carousel' | 'tag' | 'user' | 'comment' | 'media';

export interface AdminSearchResult {
  type: AdminSearchType;
  id: number;
  title: string;
  /** Textes bruts autour du terme, 3 au plus */
  excerpts: string[];
  author: ScreenAuthor | null;
  /** En-tête d'une page, avatar d'un utilisateur, vignette d'un média */
  image: string | null;
  createdAt: string | null;
  updatedAt: string | null;
  /** Adresse sur le site d'une page publiée */
  publicUrl: string | null;
}
