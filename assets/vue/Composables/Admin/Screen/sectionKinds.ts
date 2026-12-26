/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Types de section des écrans décrits par des données : une icône par type, la même sur tous les écrans
 */
import type { IconName } from '@/ts/Global/Ui/UiIcon.type';

export const SECTION_ICONS = {
  /** Textes par langue */
  label: 'globe',
  /** Couleur, rendu sur le site */
  appearance: 'palette',
  /** Activation, visibilité */
  status: 'check-circle',
  /** Contenu rédigé */
  content: 'file',
  /** Images de l'élément */
  images: 'image',
  /** Référencement */
  seo: 'search',
  /** Droits, utilisateurs */
  rights: 'user',
  /** Arbre des éléments (liens d'un menu…) */
  structure: 'list',
  /** Pages qui affichent l'élément */
  pages: 'file',
  /** Informations sur l'élément (auteur, dates) */
  info: 'info',
} as const satisfies Record<string, IconName>;

export type SectionKind = keyof typeof SECTION_ICONS;
