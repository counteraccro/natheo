/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lignes d'un bloc du tableau de bord : chacune mène à son élément
 */
import type { RouteLocationRaw } from 'vue-router';

export interface DashboardListItem {
  key: string | number;
  to: RouteLocationRaw;
  title: string;
  /** Ligne de texte sous le titre (extrait d'un commentaire) */
  text?: string;
  /** Précision discrète (auteur, date) */
  detail?: string;
  /** Rang affiché avant le titre */
  rank?: number;
}
