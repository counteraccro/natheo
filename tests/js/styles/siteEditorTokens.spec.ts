import { describe, expect, it } from 'vitest';
import { readFileSync } from 'node:fs';

const read = (path: string): string => readFileSync(`assets/styles/${path}`, 'utf8');
const names = (css: string): Set<string> => new Set([...css.matchAll(/^ {4}(--[\w-]+):/gm)].map((match) => match[1]));

/** Jetons de la sidebar, des aperçus et des thèmes du back-office, absents de l'éditeur */
const BACK_OFFICE_ONLY = /^--(theme-|preview-|side-|on-side|bench|row-disabled|primary-on-dark|font$)/;

describe('jetons de l’éditeur du site', () => {
  it('reprend les jetons du design system, en clair et en sombre', () => {
    const [light, dark] = read('admin_app/tokens.css').split(':root.dark {');
    const [siteLight, siteDark] = read('site_editor/tokens.css').split('.dark .natheo-admin {');
    const missing = (from: string, to: string) =>
      [...names(from)].filter((name) => !BACK_OFFICE_ONLY.test(name) && !names(to).has(name));
    expect(missing(light, siteLight)).toEqual([]);
    expect(missing(dark.split('\n}')[0], siteDark)).toEqual([]);
  });
});
