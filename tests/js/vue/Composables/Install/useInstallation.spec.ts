import { beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick, ref } from 'vue';
import {
  TOKEN_KEY,
  createInstallation,
  createTokenStore,
  type Installation,
} from '@/vue/Composables/Install/useInstallation';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { InstallStatus } from '@/ts/Install/Installation.type';

const STATUS: InstallStatus = {
  state: 'new',
  ready: true,
  checks: [],
  databaseServers: ['mysql', 'postgresql'],
  siteAddress: 'https://exemple.test',
};

const EMPTY = { usable: true, status: 'empty', server: 'MySQL 8.4.6', message: 'Base vide' };

const violation = (...paths: string[]) =>
  new ApiError(422, 'Invalide', null, { violations: paths.map((propertyPath) => ({ propertyPath, message: 'non' })) });

function setup() {
  const get = vi.fn().mockResolvedValue(STATUS);
  const post = vi.fn().mockImplementation((path: string) => {
    if (path === '/installation/database_check') return Promise.resolve(EMPTY);
    const step = path.split('/').pop();
    return Promise.resolve({ step, token: step === 'configuration' ? 'jeton' : step === 'finish' ? 'worker' : null });
  });
  const token = createTokenStore();
  const installation = createInstallation(
    { api: () => ({ get, post }) as unknown as ApiClient, t: (key) => key, locale: ref('fr') },
    token
  );
  return { installation, get, post, token };
}

const stepsOf = (post: ReturnType<typeof setup>['post']) =>
  post.mock.calls.map(([path]) => path as string).filter((path) => path.includes('/steps/'));

async function fill(installation: Installation) {
  await installation.load();
  installation.screen.value = 'database';
  await installation.submitDatabase();
  Object.assign(installation.site, { name: 'Mon site' });
  await installation.submitSite();
  Object.assign(installation.account, { login: 'C', email: 'c@e.test', password: 'secret', confirmation: 'secret' });
  await installation.submitAccount();
}

describe('useInstallation', () => {
  beforeEach(() => sessionStorage.clear());

  it('reprend l’adresse du site et le premier serveur disponible', async () => {
    const { installation, get } = setup();
    get.mockResolvedValue({ ...STATUS, databaseServers: ['postgresql'] });
    await installation.load();
    expect(installation.site.address).toBe('https://exemple.test');
    expect(installation.database.server).toBe('postgresql');
    await nextTick();
    expect(installation.database.port).toBe(5432);
  });

  it('garde un port saisi quand le serveur change', async () => {
    const { installation } = setup();
    installation.database.port = '8889';
    installation.database.server = 'postgresql';
    await nextTick();
    expect(installation.database.port).toBe('8889');
  });

  it('oublie le test de la base quand un accès change et bloque une base refusée', async () => {
    const { installation, post } = setup();
    installation.screen.value = 'database';
    await installation.testDatabase();
    expect(installation.databaseResult.value).toEqual(EMPTY);
    installation.database.name = 'autre';
    expect(installation.databaseResult.value).toBeNull();

    post.mockResolvedValue({ ...EMPTY, usable: false, status: 'not_empty' });
    await installation.submitDatabase();
    expect(installation.screen.value).toBe('database');
  });

  it('range les violations sous les champs, avec la confirmation du mot de passe', async () => {
    const { installation, post } = setup();
    installation.screen.value = 'account';
    Object.assign(installation.account, { password: 'a', confirmation: 'b' });
    post.mockRejectedValue(violation('email'));
    await installation.submitAccount();
    expect(installation.errors.account.all.value).toEqual({
      email: ['non'],
      confirmation: ['installation.account.confirmation_error'],
    });
    expect(installation.failure.value).toBeNull();
    expect(installation.screen.value).toBe('account');
    expect(post.mock.calls[0][1]).not.toHaveProperty('confirmation');
  });

  it('exécute les étapes dans l’ordre, sans la démonstration', async () => {
    const { installation, post, token } = setup();
    await fill(installation);
    expect(installation.screen.value).toBe('install');
    await installation.run();
    expect(stepsOf(post)).toEqual([
      '/installation/steps/configuration',
      '/installation/steps/schema',
      '/installation/steps/data',
      '/installation/steps/finish',
    ]);
    expect(installation.screen.value).toBe('finished');
    expect(token.get()).toBe('worker');
    expect(sessionStorage.getItem(TOKEN_KEY)).toBeNull();
  });

  it('reprend à l’étape qui a échoué', async () => {
    const { installation, post } = setup();
    await fill(installation);
    installation.demo.value = true;
    post.mockClear();
    const answer = post.getMockImplementation() as (path: string) => Promise<unknown>;
    let refused = true;
    post.mockImplementation((path: string) => {
      if (path.endsWith('/demo') && refused) {
        refused = false;
        return Promise.reject(new ApiError(500, 'Erreur', 'Voir les logs'));
      }
      return answer(path);
    });
    await installation.run();
    expect(installation.failure.value).toBe('Voir les logs');
    expect(installation.done.value).toBe(3);
    expect(installation.status.value?.state).toBe('resumable');
    expect(sessionStorage.getItem(TOKEN_KEY)).toBe('jeton');

    await installation.run();
    expect(stepsOf(post).slice(-2)).toEqual(['/installation/steps/demo', '/installation/steps/finish']);
    expect(installation.screen.value).toBe('finished');
  });

  it('considère le site installé si la réponse de la dernière étape s’est perdue', async () => {
    const { installation, post } = setup();
    await fill(installation);
    const answer = post.getMockImplementation() as (path: string) => Promise<unknown>;
    post.mockImplementation((path: string) =>
      path.endsWith('/finish') ? Promise.reject(new ApiError(404, 'Absent')) : answer(path)
    );
    await installation.run();
    expect(installation.screen.value).toBe('finished');
  });

  it('rouvre un écran passé et recommence les étapes', async () => {
    const { installation, post } = setup();
    await fill(installation);
    post.mockRejectedValue(new ApiError(0, 'Failed to fetch'));
    await installation.run();
    expect(installation.failure.value).toBe('installation.error.network');
    expect(installation.canOpen('finished')).toBe(false);
    installation.open('database');
    expect(installation.screen.value).toBe('database');
    expect(installation.launched.value).toBe(false);
    expect(installation.done.value).toBe(0);
    expect(installation.failure.value).toBeNull();
  });

  it('relit les textes de l’API après un changement de langue', async () => {
    const { installation, get, post } = setup();
    await installation.load();
    await installation.testDatabase();
    await installation.refresh();
    expect(get).toHaveBeenCalledTimes(2);
    expect(post).toHaveBeenCalledTimes(2);
  });

  it('garde l’échec d’une étape après un changement de langue, puis relit les textes au retour sur un formulaire', async () => {
    const { installation, get, post } = setup();
    await fill(installation);
    const answer = post.getMockImplementation() as (path: string) => Promise<unknown>;
    post.mockImplementation((path: string) =>
      path.endsWith('/schema') ? Promise.reject(new ApiError(500, 'Erreur', 'Voir les logs')) : answer(path)
    );
    await installation.run();
    get.mockClear();
    await installation.refresh();
    expect(installation.failure.value).toBe('Voir les logs');
    expect(installation.done.value).toBe(1);
    expect(get).not.toHaveBeenCalled();

    installation.open('database');
    await vi.waitFor(() => expect(installation.busy.value).toBe(false));
    expect(get).toHaveBeenCalledTimes(1);
    installation.open('checks');
    expect(get).toHaveBeenCalledTimes(1);
  });
});
