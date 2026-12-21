import { afterEach, describe, expect, it, vi } from 'vitest';
import { computed, nextTick, ref } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';
import PageEditorScreen from '@/vue/Components/Admin/Themes/NatheoAtelier/Pages/PageEditorScreen.vue';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { UI_LABELS } from '@/vue/Composables/Admin/Ui/useUiLabels';
import type { PageAction, PageActions } from '@/vue/Composables/Admin/Page/usePageActions';
import { bootstrap } from '@tests/vue/Composables/Admin/support';
import { labels } from '@tests/vue/Components/Admin/Ui/support';

const action = (id: string, values: Partial<PageAction> = {}): PageAction => ({
  id,
  label: id,
  icon: 'check',
  run: vi.fn(),
  ...values,
});

const actions: PageActions = {
  back: vi.fn(),
  showsAutosave: computed(() => true),
  autosaveText: computed(() => 'Enregistré'),
  autosaveTone: computed(() => 'success'),
  main: computed(() => [action('save', { submit: true, run: undefined }), action('publish', { variant: 'primary' })]),
  preview: computed(() => action('preview', { href: '/preview/4', run: undefined })),
  secondary: computed(() => [action('toggle'), action('archive')]),
  remove: computed(() => action('delete', { danger: true })),
  refusing: ref(false),
  busy: computed(() => false),
  refuse: vi.fn(),
};

vi.mock('@/vue/Composables/Admin/Page/usePageEditorScreen', () => ({
  usePageEditorScreen: () => ({
    editor: {
      page: ref({ status: 'draft' }),
      form: ref({}),
      error: ref(null),
      loading: ref(false),
    },
    formId: 'page-form',
    ready: computed(() => true),
    title: computed(() => 'Modifier la page #4'),
    description: computed(() => 'Page de admin'),
    actions,
    meta: computed(() => [{ name: 'author', label: 'Auteur', value: 'admin' }]),
    submit: vi.fn(),
  }),
}));

afterEach(() => {
  document.body.innerHTML = '';
});

async function mountScreen() {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/pages', name: 'page_index', component: { render: () => null } },
      { path: '/pages/:id', name: 'page_edit', component: { render: () => null } },
    ],
  });
  await router.push('/pages/4');
  return mount(PageEditorScreen, {
    props: { id: 4 },
    attachTo: document.body,
    global: {
      plugins: [router],
      provide: {
        [ADMIN_CONTEXT as symbol]: createAdminContext(bootstrap()),
        [UI_LABELS as symbol]: labels,
      },
      stubs: { PageEditorBody: true, PagePublicationRail: true, PageRefuseDialog: true },
    },
  });
}

describe('PageEditorScreen (Natheo-Atelier)', () => {
  it('met l’état, l’aperçu et les actions principales dans l’en-tête, le reste dans le menu « Plus »', async () => {
    const wrapper = await mountScreen();
    await flushPromises();
    expect(wrapper.get('h1').text()).toBe('Modifier la page #4');
    expect(wrapper.get('[role="status"]').text()).toBe('Enregistré');
    const buttons = wrapper.findAll('button:not([aria-haspopup]), a[target]').map((element) => element.text());
    expect(buttons).toEqual(['preview', 'save', 'publish']);
    expect(wrapper.get('button[type="submit"]').attributes('form')).toBe('page-form');

    await wrapper.get('button[aria-haspopup="menu"]').trigger('click');
    await nextTick();
    await nextTick();
    const items = [...document.querySelectorAll<HTMLElement>('[role="menuitem"]')];
    expect(items.map((item) => item.textContent?.trim())).toEqual(['toggle', 'archive', 'delete']);
    items[0].click();
    expect(actions.secondary.value[0].run).toHaveBeenCalled();

    expect(wrapper.get('dl dt').text()).toBe('Auteur');
  });
});
