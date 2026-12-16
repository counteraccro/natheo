import { describe, expect, it } from 'vitest';

const sources = import.meta.glob<string>(['/assets/vue/**/*.{vue,ts}', '/assets/overwrite/vue/**/*.{vue,ts}'], {
  eager: true,
  query: '?raw',
  import: 'default',
});

/** Fichiers qui créent l'erreur réseau : le client de l'API et le helper de conversion */
const ALLOWED = [
  '/assets/vue/Composables/Global/Api/ApiClient.ts',
  '/assets/vue/Composables/Global/Api/notifyApiError.ts',
];

/**
 * Lignes qui convertissent une exception en ApiError sans passer par toApiError()
 */
const conversions = (source: string): string[] =>
  source
    .split('\n')
    .filter((line) => line.includes('ApiError.fromNetwork('))
    .map((line) => line.trim());

describe("Conversion des erreurs de l'API", () => {
  it('trouve les sources', () => {
    expect(Object.keys(sources).length).toBeGreaterThan(100);
  });

  it.each(Object.entries(sources).filter(([file]) => !ALLOWED.includes(file)))(
    '%s passe par toApiError() ou notifyApiError()',
    (_file, source) => {
      expect(conversions(source)).toEqual([]);
    }
  );

  it('repère une conversion écrite à la main', () => {
    expect(
      conversions('const error = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);\nnotify(x);')
    ).toEqual(['const error = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);']);
  });
});
