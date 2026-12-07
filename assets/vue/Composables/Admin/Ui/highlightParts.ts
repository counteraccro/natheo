/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Découpe d'un texte autour des occurrences d'un terme, sans tenir compte de la casse ni des accents
 */

export interface HighlightPart {
  text: string;
  /** Occurrence du terme */
  match: boolean;
}

/**
 * Forme comparable d'un texte : minuscules sans accents
 * @param value
 */
function fold(value: string): string {
  return value.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
}

/**
 * Parties du texte, les occurrences du terme marquées ; le texte entier quand le terme est vide
 * @param text
 * @param term
 */
export function highlightParts(text: string, term: string): HighlightPart[] {
  const needle = fold(term.trim());
  if (needle === '' || text === '') return text === '' ? [] : [{ text, match: false }];

  // Position dans le texte d'origine de chaque caractère de la forme comparable
  let folded = '';
  const origins: number[] = [];
  let index = 0;
  for (const char of text) {
    const part = fold(char);
    folded += part;
    for (let i = 0; i < part.length; i++) origins.push(index);
    index += char.length;
  }
  origins.push(text.length);

  const parts: HighlightPart[] = [];
  let from = 0;
  let found = folded.indexOf(needle);
  while (found !== -1) {
    const start = origins[found];
    const end = origins[found + needle.length];
    if (start > from) parts.push({ text: text.slice(from, start), match: false });
    parts.push({ text: text.slice(start, end), match: true });
    from = end;
    found = folded.indexOf(needle, found + needle.length);
  }
  if (from < text.length) parts.push({ text: text.slice(from), match: false });
  return parts;
}
