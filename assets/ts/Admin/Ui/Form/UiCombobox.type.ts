/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Types de UiCombobox : résultats chargés par le module
 */
import type { BadgeTone } from '@/ts/Admin/Ui/Display/UiBadge.type';

/** Résultat d'une recherche */
export interface ComboboxOption<V extends string | number = string | number> {
  value: V;
  label: string;
  /** Couleur d'une pastille avant le libellé (tag) */
  color?: string;
  /** Ligne sous le libellé (chemin, auteur…) */
  description?: string;
  /** Remarque affichée sous la description ; la raison du refus d'un résultat non sélectionnable */
  note?: string;
  /** Résultat affiché sans pouvoir être choisi */
  disabled?: boolean;
  badge?: { label: string; tone: BadgeTone };
}

/** Recherche du module : résultats du terme saisi, abandonnée quand signal l'est */
export type ComboboxSearch<V extends string | number = string | number> = (
  term: string,
  signal: AbortSignal
) => Promise<ComboboxOption<V>[]>;
