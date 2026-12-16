/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Nonce de la page du back-office, exigé par la CSP pour les styles et scripts ajoutés à l'exécution
 */

/**
 * Nonce porté par le script theme-init, chaîne vide hors de l'application
 * @param doc
 */
export function pageNonce(doc: Document = document): string {
  return doc.querySelector<HTMLScriptElement>('script#theme-init')?.nonce ?? '';
}
