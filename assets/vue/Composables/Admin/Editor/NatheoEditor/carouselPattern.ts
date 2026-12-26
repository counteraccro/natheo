/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écriture de la référence à un carrousel, avec les mêmes limites que la lecture du serveur (CarouselReference)
 */
const REFERENCE = String.raw`\[\[carousel:([1-9]\d{0,8})\]\]`;

/** Référence seule sur la première ligne du texte, lignes vides suivantes comprises */
export const LEADING_REFERENCE = new RegExp(String.raw`^ {0,3}${REFERENCE}[ \t]*(?:\n+|$)`);

/** Ligne d'une référence, seule ou derrière des marques de citation et de liste */
export const REFERENCE_LINE = new RegExp(String.raw`^(?:[\s>*+-]|\d{1,9}[.)])*${REFERENCE}\s*$`);
