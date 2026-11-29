/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Types de UiFileDrop
 */

/** Fichiers lâchés ou choisis, avec l'élément visé par le dépôt (null hors d'une cible ou au choix par la fenêtre) */
export interface FileDropPayload {
  files: File[];
  target: HTMLElement | null;
}
