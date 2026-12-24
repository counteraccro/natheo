import { afterEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import AuthApp from '@/vue/Components/Admin/Auth/AuthApp.vue';
import { AUTH_CONTEXT, createAuthContext } from '@/vue/Composables/Admin/Auth/useAuthContext';
import type { AdminAuthBootstrap } from '@/ts/Admin/Auth/AdminAuth.type';

function bootstrap(overrides: Partial<AdminAuthBootstrap> = {}): AdminAuthBootstrap {
  return {
    screen: 'login',
    locale: 'fr',
    api: '/api/v2',
    site: { name: 'Nathéo', url: '/' },
    urls: { login: '/fr/admin/login', forgot: '/fr/admin/reset-password/update', logout: '/fr/admin/logout' },
    resetLifetime: 30,
    messages: {
      admin_ui: {},
      admin_auth: {
        'admin_auth.login.throttled_text': 'Réessayez dans {minutes} minutes',
        'admin_auth.login.connected': 'Session ouverte : {login}',
        'admin_auth.forgot.sent_lead': 'Lien envoyé à {email}, valable {minutes} minutes',
      },
    },
    login: null,
    password: null,
    ...overrides,
  };
}

function mountAuth(data: AdminAuthBootstrap) {
  return mount(AuthApp, { global: { provide: { [AUTH_CONTEXT as symbol]: createAuthContext(data) } } });
}

function mockFetch(response: Response) {
  const fetchMock = vi.fn<typeof fetch>().mockResolvedValue(response);
  vi.stubGlobal('fetch', fetchMock);
  return fetchMock;
}

const problem = (status: number, body: object = {}) =>
  new Response(JSON.stringify({ title: 'Erreur', ...body }), { status });

const login = {
  csrfToken: 'csrf-1',
  lastUsername: 'camille@example.test',
  error: null,
  throttled: null,
  passwordChanged: false,
  connectedAs: null,
};

afterEach(() => {
  vi.unstubAllGlobals();
});

describe('AuthApp', () => {
  it('envoie la connexion au pare-feu avec le jeton CSRF et le dernier email', () => {
    const wrapper = mountAuth(bootstrap({ login }));
    const form = wrapper.get('form');
    expect(form.attributes('action')).toBe('/fr/admin/login');
    expect(form.attributes('method')).toBe('post');
    expect((wrapper.get('input[name="email"]').element as HTMLInputElement).value).toBe('camille@example.test');
    expect(wrapper.get('input[name="password"]').attributes('autocomplete')).toBe('current-password');
    expect(wrapper.get('input[name="_csrf_token"]').attributes('value')).toBe('csrf-1');
    expect(wrapper.find('input[name="_remember_me"]').exists()).toBe(true);
    expect(document.title).toBe('admin_auth.login.title – Nathéo');
  });

  it('affiche le blocage, la session ouverte et le mot de passe enregistré', () => {
    const wrapper = mountAuth(
      bootstrap({ login: { ...login, throttled: 15, error: 'Ignoré', connectedAs: 'camille', passwordChanged: true } })
    );
    const text = wrapper.text();
    expect(text).toContain('Réessayez dans 15 minutes');
    expect(text).not.toContain('Ignoré');
    expect(text).toContain('Session ouverte : camille');
    expect(text).toContain('admin_auth.login.password_changed_title');
    expect(wrapper.get('a[href="/fr/admin/logout"]').text()).toBe('admin_auth.login.logout');
  });

  it('demande le lien sans token puis affiche le même message que le compte existe ou non', async () => {
    const fetchMock = mockFetch(new Response(null, { status: 202 }));
    const wrapper = mountAuth(bootstrap({ screen: 'forgot' }));
    await wrapper.get('input[type="email"]').setValue(' camille@example.test ');
    await wrapper.get('form').trigger('submit');
    await flushPromises();

    const [url, init] = fetchMock.mock.calls[0];
    expect(String(url)).toMatch(/^\/api\/v2\/password_reset_requests(\?|$)/);
    expect(JSON.parse(String(init?.body))).toEqual({ email: 'camille@example.test', locale: 'fr' });
    expect(init?.headers).not.toHaveProperty('Authorization');
    expect(wrapper.text()).toContain('Lien envoyé à camille@example.test, valable 30 minutes');

    await wrapper.get('button[type="button"]').trigger('click');
    expect(wrapper.find('form').exists()).toBe(true);
  });

  it('montre la violation du champ ou le blocage de la demande', async () => {
    mockFetch(problem(422, { violations: [{ propertyPath: 'email', message: 'Adresse invalide.' }] }));
    const wrapper = mountAuth(bootstrap({ screen: 'forgot' }));
    await wrapper.get('form').trigger('submit');
    await flushPromises();
    expect(wrapper.get('input[type="email"]').attributes('aria-invalid')).toBe('true');
    expect(wrapper.text()).toContain('Adresse invalide.');

    mockFetch(problem(429));
    await wrapper.get('form').trigger('submit');
    await flushPromises();
    expect(wrapper.text()).toContain('admin_auth.forgot.throttled_title');
  });

  it('enregistre le mot de passe puis ouvre la connexion', async () => {
    const fetchMock = mockFetch(new Response(null, { status: 204 }));
    const assign = vi.fn();
    vi.stubGlobal('location', { origin: window.location.origin, href: window.location.href, assign });
    const wrapper = mountAuth(
      bootstrap({ screen: 'password', password: { key: 'cle-1', login: 'camille', isNew: true } })
    );
    expect(wrapper.text()).toContain('admin_auth.password.title_new');
    await wrapper.get('input[autocomplete="new-password"]').setValue('Secret#2026');
    await wrapper.get('form').trigger('submit');
    await flushPromises();

    expect(JSON.parse(String(fetchMock.mock.calls[0][1]?.body))).toEqual({ key: 'cle-1', password: 'Secret#2026' });
    expect(assign).toHaveBeenCalledWith('/fr/admin/login?password=changed');
  });

  it('liste les règles manquantes et passe au lien expiré sur un 404', async () => {
    mockFetch(
      problem(422, {
        violations: [
          { propertyPath: 'password', message: 'Ajoutez une majuscule.' },
          { propertyPath: 'password', message: 'Ajoutez un chiffre.' },
        ],
      })
    );
    const wrapper = mountAuth(
      bootstrap({ screen: 'password', password: { key: 'cle-1', login: 'camille', isNew: false } })
    );
    await wrapper.get('form').trigger('submit');
    await flushPromises();
    expect(wrapper.text()).toContain('Ajoutez une majuscule.');
    expect(wrapper.text()).toContain('Ajoutez un chiffre.');

    mockFetch(problem(404));
    await wrapper.get('form').trigger('submit');
    await flushPromises();
    expect(wrapper.get('h1').text()).toBe('admin_auth.expired.title');
    expect(wrapper.get('a[href="/fr/admin/reset-password/update"]').text()).toContain('admin_auth.expired.submit');
  });
});
