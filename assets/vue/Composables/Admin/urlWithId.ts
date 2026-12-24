/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Adresse d'un élément tirée d'une adresse modèle du bootstrap, générée avec l'identifiant 0
 */

/**
 * Remplace l'identifiant 0 de fin de l'adresse modèle, null sans adresse ou sans identifiant
 * @param template adresse terminée par /0
 * @param id
 */
export function urlWithId(template: string | null | undefined, id: number | string | null | undefined): string | null {
  if (!template || id === null || id === undefined || id === '') return null;
  return template.replace(/\/0$/, `/${id}`);
}
