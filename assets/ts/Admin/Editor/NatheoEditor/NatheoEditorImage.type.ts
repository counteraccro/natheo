/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Types de l'image de Natheo-Editor : taille relative à la colonne du texte et alignement
 */

/** Taille d'une image, sans valeur la taille d'origine limitée à la colonne */
export type NatheoEditorImageSize = 'small' | 'medium' | 'large' | 'full';

/** Alignement d'une image, sans valeur dans le fil du texte */
export type NatheoEditorImageAlign = 'left' | 'center' | 'right';

/** Taille et alignement lus dans les attributs {...} d'une image */
export interface NatheoEditorImageLayout {
  size: NatheoEditorImageSize | null;
  align: NatheoEditorImageAlign | null;
}
