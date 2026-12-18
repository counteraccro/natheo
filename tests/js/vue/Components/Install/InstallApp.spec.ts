import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import InstallApp from '@/vue/Components/Install/InstallApp.vue';
import { INSTALL_CONTEXT, createInstallContext } from '@/vue/Composables/Install/useInstallContext';
import type { InstallBootstrap, InstallLanguage, InstallStatus } from '@/ts/Install/Installation.type';

const language = (code: string, name: string, title: string): InstallLanguage => ({
  name,
  messages: { admin_ui: {}, installation: { 'installation.checks.title': title } },
  commands: [{ line: 'php bin/console messenger:consume async', description: 'Tâches', usage: 'worker' }],
  urls: { page: `/${code}/installation`, login: `/${code}/admin/login` },
});

const bootstrap = (): InstallBootstrap => ({
  locale: 'fr',
  api: '/api/v2',
  databaseServers: { mysql: 'MySQL / MariaDB', postgresql: 'PostgreSQL' },
  languages: { fr: language('fr', 'Français', 'Installation'), en: language('en', 'English', 'Setup') },
});

const STATUS: InstallStatus = {
  state: 'new',
  ready: true,
  checks: [{ name: 'php', valid: true, title: 'PHP 8.4', detail: 'Version 8.4.1 demandée' }],
  databaseServers: ['mysql'],
  siteAddress: 'https://exemple.test',
};

function mockFetch(status: Partial<InstallStatus> = {}) {
  const fetchMock = vi
    .fn<typeof fetch>()
    .mockImplementation(() => Promise.resolve(new Response(JSON.stringify({ ...STATUS, ...status }))));
  vi.stubGlobal('fetch', fetchMock);
  return fetchMock;
}

async function mountInstall() {
  const context = createInstallContext(bootstrap());
  const wrapper = mount(InstallApp, { global: { provide: { [INSTALL_CONTEXT as symbol]: context } } });
  await flushPromises();
  return { wrapper, context };
}

describe('InstallApp', () => {
  beforeEach(() => {
    sessionStorage.clear();
    vi.stubGlobal('scrollTo', vi.fn());
  });
  afterEach(() => vi.unstubAllGlobals());

  it('affiche les vérifications et ouvre la base de données', async () => {
    mockFetch();
    const { wrapper, context } = await mountInstall();
    expect(wrapper.text()).toContain('PHP 8.4');
    await wrapper.get('main button').trigger('click');
    expect(context.installation.screen.value).toBe('database');
    expect(wrapper.findAll('nav li button')).toHaveLength(1);
    expect(wrapper.get('[aria-current="step"]').text()).toContain('installation.step.database');
  });

  it('ferme le formulaire quand une vérification échoue ou que l’installation est commencée ailleurs', async () => {
    mockFetch({ ready: false, checks: [{ ...STATUS.checks[0], valid: false }] });
    expect((await mountInstall()).wrapper.get('main button').text()).toBe('installation.checks.button_retry');
    mockFetch({ state: 'started' });
    const { wrapper } = await mountInstall();
    expect(wrapper.text()).toContain('installation.started.title');
    expect(wrapper.text()).not.toContain('PHP 8.4');
  });

  it('change de langue sur place en gardant la saisie', async () => {
    const fetchMock = mockFetch();
    const { wrapper, context } = await mountInstall();
    await wrapper.get('main button').trigger('click');
    context.installation.database.user = 'natheo';
    expect(document.title).toContain('Installation');
    context.locale.value = 'en';
    await flushPromises();
    expect(window.location.pathname).toBe('/en/installation');
    expect(document.documentElement.lang).toBe('en');
    expect(document.title).toContain('Setup');
    expect(String(fetchMock.mock.lastCall?.[0])).toContain('locale=en');
    expect(context.installation.database.user).toBe('natheo');
  });

  it('renvoie le jeton de l’installation commencée dans l’onglet', async () => {
    sessionStorage.setItem('natheoInstallationToken', 'jeton');
    const fetchMock = mockFetch({ state: 'resumable' });
    const { wrapper } = await mountInstall();
    expect(fetchMock.mock.calls[0][1]?.headers).toMatchObject({ 'X-Installation-Token': 'jeton' });
    expect(wrapper.text()).toContain('installation.checks.resumable');
  });
});
