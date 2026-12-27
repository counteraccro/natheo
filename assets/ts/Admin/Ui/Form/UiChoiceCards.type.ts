/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Option et disposition d'un UiChoiceCards
 */

export interface ChoiceCardOption<T extends string | number | null = string> {
  value: T;
  label: string;
  /** Explication sous le libellé, disposition card seulement */
  description?: string;
  disabled?: boolean;
}

/** card : vignette au-dessus du libellé ; inline : vignette à gauche ; icon : vignette seule, libellé en infobulle */
export type ChoiceCardsLayout = 'card' | 'inline' | 'icon';

export type ChoiceCardsSize = 'sm' | 'md';
