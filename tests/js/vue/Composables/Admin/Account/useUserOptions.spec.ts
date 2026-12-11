import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { localizedLocation, useUserOptions, type UserOptions } from '@/vue/Composables/Admin/Account/useUserOptions';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { notificationState } from '@/vue/Composables/Global/toast';
import { bootstrap } from '@tests/vue/Composables/Admin/support';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminOption, AdminOptionCategory } from '@/ts/Admin/Api/AdminOption.type';

const INTERFACE: AdminOptionCategory = {
  id: 'interface',
  title: 'Interface',
  description: '',
  icon: 'sliders',
  position: 10,
};
const PERSONAL: AdminOptionCategory = {
  id: 'personal_data',
  title: 'Données',
  description: 'Sur le site',
  icon: 'user-circle',
  position: 20,
};

const optionOf = (id: string, value: string, category = INTERFACE): AdminOption => ({
  id,
  type: 'choice',
  label: id,
  help: null,
  placeholder: null,
  required: false,
  value,
  translations: [],
  emptyFallback: false,
  choices: [],
  category,
  permissions: { edit: true, disable: false, delete: false },
});

async function setup(api: Partial<Record<keyof ApiClient, unknown>> = {}) {
  const members = [
    optionOf('language', 'fr'),
    optionOf('items_per_page', '20'),
    optionOf('admin_theme', 'natheo_studio'),
    optionOf('name_display', 'email', PERSONAL),
  ];
  const client = {
    getCollection: vi.fn(() => Promise.resolve({ members, total: members.length, page: 1, lastPage: 1 })),
    getResource: vi.fn((path: string) =>
      Promise.resolve({ data: members.find((option) => path.endsWith(option.id)), etag: '"v1"' })
    ),
    patch: vi.fn((path: string, body: { value: string | boolean }) =>
      Promise.resolve({ ...members.find((option) => path.endsWith(option.id))!, value: body.value })
    ),
    ...api,
  };
  const context = createAdminContext(bootstrap());
  Object.assign(context, { api: client as unknown as ApiClient });
  let options!: UserOptions;
  mount(
    defineComponent({
      setup() {
        options = useUserOptions();
        return () => h('div');
      },
    }),
    { global: { provide: { [ADMIN_CONTEXT as symbol]: context } } }
  );
  await flushPromises();
  return { options, client, context };
}

afterEach(() => {
  notificationState.items.splice(0);
  vi.restoreAllMocks();
});

describe('localizedLocation', () => {
  it('remplace la langue du préfixe en gardant le chemin, les filtres et l’ancre', () => {
    const url = new URL('https://site.test/admin/fr/account/options?x=1#langue');
    expect(localizedLocation('/admin/fr/', 'en', url)).toBe('/admin/en/account/options?x=1#langue');
  });
});

describe('useUserOptions', () => {
  it('classe les options par catégorie dans l’ordre reçu', async () => {
    const { options } = await setup();
    expect(options.loading.value).toBe(false);
    expect(options.groups.value.map((group) => [group.category.id, group.options.map((option) => option.id)])).toEqual([
      ['interface', ['language', 'items_per_page', 'admin_theme']],
      ['personal_data', ['name_display']],
    ]);
  });

  it('enregistre un choix avec la version lue et le signale', async () => {
    const { options, client, context } = await setup();
    await options.save(options.options.value[1], '50');
    expect(client.patch).toHaveBeenCalledWith(
      '/admin/user_options/items_per_page',
      { value: '50' },
      { ifMatch: '"v1"' }
    );
    expect(options.options.value[1].value).toBe('50');
    expect(options.saved.value).toBe('items_per_page');
    expect(context.bootstrap.options.itemsPerPage).toBe(50);
  });

  it('envoie un interrupteur en booléen', async () => {
    const { options, client } = await setup();
    const option: AdminOption = { ...optionOf('compact', ''), type: 'boolean', value: false };
    await options.save(option, true);
    expect(client.patch).toHaveBeenCalledWith('/admin/user_options/compact', { value: true }, { ifMatch: '"v1"' });
    expect(options.saved.value).toBe('compact');
  });

  it('ne réenregistre pas la valeur courante', async () => {
    const { options, client } = await setup();
    await options.save(options.options.value[3], 'email');
    expect(client.patch).not.toHaveBeenCalled();
  });

  it('recharge l’application dans la langue choisie', async () => {
    const assign = vi.fn();
    vi.spyOn(window, 'location', 'get').mockReturnValue({
      ...window.location,
      pathname: '/admin/fr/account/options',
      search: '',
      hash: '',
      assign,
    } as Location);
    const { options } = await setup();
    await options.save(options.options.value[0], 'es');
    expect(assign).toHaveBeenCalledWith('/admin/es/account/options');
  });

  it('garde la valeur enregistrée quand l’API refuse le choix', async () => {
    const { options } = await setup({
      patch: vi.fn(() => Promise.reject(new ApiError(422, 'Données invalides', 'Valeur refusée'))),
    });
    await options.save(options.options.value[3], 'login');
    expect(options.options.value[3].value).toBe('email');
    expect(options.saving.value).toBeNull();
    expect(notificationState.items[0]).toMatchObject({ type: 'danger', title: 'Données invalides' });
  });
});
