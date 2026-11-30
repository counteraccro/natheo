/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture des liens et des images Markdown par les modules de Natheo-Editor
 */

/** Destination et titre facultatif : (url "titre") */
export const DESTINATION =
  /^\(\s*(<[^<>\n]*>|[^\s()]*(?:\([^\s()]*\)[^\s()]*)*)(?:\s+("[^"]*"|'[^']*'|\([^()]*\)))?\s*\)/;

/**
 * Fin du texte d'un lien ouvert en tête de src, crochets imbriqués compris
 * @param src
 * @return position du crochet fermant, -1 sans fermeture
 */
export function closingBracket(src: string): number {
  let depth = 0;
  for (let index = 0; index < src.length; index++) {
    const char = src[index];
    if (char === '\\') index++;
    else if (char === '[') depth++;
    else if (char === ']' && --depth === 0) return index;
    else if (char === '\n' && src[index + 1] === '\n') return -1;
  }
  return -1;
}

/**
 * Adresse et titre lus dans une destination
 * @param match résultat de DESTINATION
 */
export function destinationOf(match: RegExpExecArray): { href: string; title: string | null } {
  return { href: match[1].replace(/^<|>$/g, ''), title: match[2]?.slice(1, -1) ?? null };
}

/**
 * Destination écrite avec le premier délimiteur de titre absent du titre, qui en lit un seul sans échappement
 * @param href
 * @param title titre lu par destinationOf(), null sans titre
 */
export function writeDestination(href: string, title: string | null): string {
  if (title === null) return href;
  if (!title.includes('"')) return `${href} "${title}"`;
  if (!title.includes("'")) return `${href} '${title}'`;
  return `${href} (${title})`;
}
