import { describe, expect, it } from 'vitest';
import { readFileSync } from 'node:fs';

const read = (path: string): string => readFileSync(`assets/styles/${path}`, 'utf8');

/** Jetons d'une règle, valeur par défaut d'une variable --editor-* et couleur d'un thème résolues */
const tokens = (css: string, themes: Record<string, string> = {}): Record<string, string> =>
  Object.fromEntries(
    [...css.matchAll(/^ {4}(--[\w-]+):\s*([^;]+);/gm)].map(([, name, value]) => [
      name,
      value
        .replace(/^var\(--editor-[\w-]+, (.+)\)$/s, '$1')
        .replace(/^var\((--theme-[\w-]+)\)$/, (_, key) => themes[key]),
    ])
  );

/** Jetons de la sidebar, des aperçus et des thèmes du back-office, absents de l'éditeur */
const BACK_OFFICE_ONLY = /^--(theme-|preview-|side-|on-side|bench|row-disabled|primary-on-dark|font$)/;

describe('jetons de l’éditeur du site', () => {
  it('reprend les valeurs du design system, en clair et en sombre', () => {
    const [light, dark] = read('admin_app/tokens.css').split(':root.dark {');
    const [siteLight, siteDark] = read('site_editor/tokens.css').split('.dark .natheo-admin {');
    const themes = tokens(light);
    const shared = (css: string) =>
      Object.fromEntries(Object.entries(tokens(css, themes)).filter(([name]) => !BACK_OFFICE_ONLY.test(name)));
    expect(tokens(siteLight)).toEqual(shared(light));
    expect(tokens(siteDark)).toEqual(shared(dark.split('\n}')[0]));
  });
});
