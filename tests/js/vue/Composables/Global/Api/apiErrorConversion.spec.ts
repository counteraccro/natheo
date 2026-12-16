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

/** Notification du titre et du détail d'une erreur, propre à notifyApiError() */
const HAND_NOTIFY = /notify\(\s*'danger',\s*[\w.]+\.title,\s*[\w.]+\.detail\b/;

/**
 * Lignes qui convertissent ou notifient une erreur de l'API sans passer par les helpers
 */
const conversions = (source: string): string[] =>
  source
    .split('\n')
    .filter((line) => line.includes('ApiError.fromNetwork(') || HAND_NOTIFY.test(line))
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

  it("repère une notification de l'erreur écrite à la main", () => {
    expect(conversions("notify('danger', error.title, error.detail ?? undefined);")).toEqual([
      "notify('danger', error.title, error.detail ?? undefined);",
    ]);
    expect(conversions("notify('danger', t('media.notify.download_failed'), error.detail ?? error.title);")).toEqual(
      []
    );
  });
});
