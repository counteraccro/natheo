import { describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter, RouterView } from 'vue-router';
import StudioScreen from '@admin/Modules/SystemOption/SystemOptionScreen.vue';
import AtelierScreen from '@admin/Themes/NatheoAtelier/Pages/SystemOptionScreen.vue';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { UI_LABELS } from '@/vue/Composables/Admin/Ui/useUiLabels';
import { bootstrap } from '@tests/vue/Composables/Admin/support';
import { labels } from '@tests/vue/Components/Admin/Ui/support';
import type { Component } from 'vue';
import type { AdminOption, AdminOptionCategory } from '@/ts/Admin/Api/AdminOption.type';

const t = (key: string, params: Record<string, unknown> = {}): string =>
  Object.keys(params).length ? `${key} ${JSON.stringify(params)}` : key;

const SITE: AdminOptionCategory = { id: 'site', title: 'Site', description: 'Le site', icon: 'globe', position: 10 };
const ADMIN: AdminOptionCategory = {
  id: 'admin',
  title: 'Back-office',
  description: '',
  icon: 'sliders',
  position: 20,
};

const optionOf = (id: string, values: Partial<AdminOption> = {}): AdminOption => ({
  id,
  type: 'text',
  label: id,
  help: null,
  placeholder: null,
  required: false,
  value: '',
  translations: [],
  emptyFallback: false,
  choices: [],
  category: SITE,
  permissions: { edit: true, disable: false, delete: false },
  ...values,
});

async function mountScreen(screen: Component, path = '/system-options') {
  const members = [
    optionOf('site_name', { value: 'Nathéo' }),
    optionOf('page_validation', { type: 'boolean', value: false, category: ADMIN }),
  ];
  const api = {
    getCollection: vi.fn(() => Promise.resolve({ members, total: members.length, page: 1, lastPage: 1 })),
    getResource: vi.fn((url: string) =>
      Promise.resolve({ data: members.find((option) => url.endsWith(option.id)), etag: '"v1"' })
    ),
    patch: vi.fn((url: string, body: { value: string }) =>
      Promise.resolve({ ...members.find((option) => url.endsWith(option.id))!, value: body.value })
    ),
  };
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [{ path: '/system-options', name: 'system_options', component: screen }],
  });
  await router.push(path);
  const context = { ...createAdminContext(bootstrap()), t, api };
  const wrapper = mount(RouterView, {
    global: { plugins: [router], provide: { [ADMIN_CONTEXT as symbol]: context, [UI_LABELS as symbol]: labels } },
  });
  await flushPromises();
  return { wrapper, api };
}

describe.each([
  ['Natheo-Studio', StudioScreen],
  ['Natheo-Atelier', AtelierScreen],
])('SystemOptionScreen %s', (_, screen) => {
  it('liste les catégories et ouvre la première', async () => {
    const { wrapper } = await mountScreen(screen);
    const links = wrapper.findAll('a[href^="?category="]');
    expect(links.map((link) => link.text())).toEqual([
      expect.stringContaining('Site'),
      expect.stringContaining('Back-office'),
    ]);
    expect(links[0].attributes('aria-current')).toBe('page');
    expect(wrapper.text()).toContain('option_system.screen.save');
  });

  it('signale une saisie en cours et l’enregistre par le bouton', async () => {
    const { wrapper, api } = await mountScreen(screen);
    expect(wrapper.text()).not.toContain('option_system.screen.modified');
    await wrapper.get('input').setValue('Mon site');
    expect(wrapper.text()).toContain('option_system.screen.modified');

    const save = wrapper.findAll('button').find((button) => button.text() === 'option_system.screen.save')!;
    expect(save.attributes('disabled')).toBeUndefined();
    await save.trigger('click');
    await flushPromises();
    expect(api.patch).toHaveBeenCalledWith(
      '/admin/system_options/site_name',
      { value: 'Mon site' },
      {
        ifMatch: '"v1"',
      }
    );
    expect(wrapper.text()).not.toContain('option_system.screen.modified');
  });

  it('n’affiche pas de bouton dans une catégorie enregistrée dès le choix', async () => {
    const { wrapper } = await mountScreen(screen, '/system-options?category=admin');
    expect(wrapper.text()).not.toContain('option_system.screen.save');
  });
});
