import { describe, expect, it } from 'vitest';
import myAccountModule from '@admin/Modules/MyAccount/module';

const sources = import.meta.glob<string>(
  ['/assets/vue/Components/Admin/Modules/MyAccount/*.vue', '/assets/vue/Components/Admin/Themes/*/**/Account*.vue'],
  { eager: true, query: '?raw', import: 'default' }
);

const catalogues = import.meta.glob<string>('/translations/user+intl-icu.*.yaml', {
  eager: true,
  query: '?raw',
  import: 'default',
});

/** Clés du catalogue, une par ligne « clé: valeur » */
const catalogue = (locale: string): Set<string> =>
  new Set(catalogues[`/translations/user+intl-icu.${locale}.yaml`].split('\n').map((line) => line.split(':')[0]));

/** Clés du domaine user écrites dans les écrans du compte */
const keys = [
  ...new Set(
    Object.values(sources).flatMap((source) => [...source.matchAll(/t\('(user\.[a-z_.]+)'/g)].map((m) => m[1]))
  ),
];

describe('module Mon compte', () => {
  it('déclare Mon compte et Mes options', () => {
    expect(myAccountModule.id).toBe('my_account');
    expect(myAccountModule.domains).toEqual(['user']);
    expect(myAccountModule.routes.map((route) => [route.name, route.path, route.meta?.operation])).toEqual([
      ['account_index', '/account', 'admin_account_get'],
      ['account_options', '/account/options', 'admin_user_option_get_collection'],
    ]);
    expect(myAccountModule.routes[1].meta?.breadcrumb).toEqual(['account_index']);
  });

  it.each(['fr', 'en', 'es'])('traduit chaque clé des écrans en %s', (locale) => {
    const messages = catalogue(locale);
    expect(keys.length).toBeGreaterThan(20);
    expect(keys.filter((key) => !messages.has(key))).toEqual([]);
  });
});
