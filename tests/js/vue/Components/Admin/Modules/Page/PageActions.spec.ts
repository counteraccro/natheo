import { afterEach, describe, expect, it, vi } from 'vitest';
import { computed, nextTick, ref } from 'vue';
import { mount } from '@vue/test-utils';
import PageActionBar from '@/vue/Components/Admin/Modules/Page/PageActionBar.vue';
import PageActionPanel from '@/vue/Components/Admin/Modules/Page/PageActionPanel.vue';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { UI_LABELS } from '@/vue/Composables/Admin/Ui/useUiLabels';
import type { PageAction, PageActions } from '@/vue/Composables/Admin/Page/usePageActions';
import { bootstrap } from '@tests/vue/Composables/Admin/support';
import { labels } from '@tests/vue/Components/Admin/Ui/support';

afterEach(() => {
  document.body.innerHTML = '';
});

/** Actions d'une page en ligne avec brouillon, publiable par l'utilisateur */
function pageActions(): PageActions {
  const action = (id: string, values: Partial<PageAction> = {}): PageAction => ({
    id,
    label: id,
    icon: 'check',
    run: vi.fn(),
    ...values,
  });
  return {
    back: vi.fn(),
    showsAutosave: computed(() => true),
    autosaveText: computed(() => 'Enregistré'),
    autosaveTone: computed(() => 'success'),
    main: computed(() => [action('save', { submit: true, run: undefined }), action('publish', { variant: 'primary' })]),
    preview: computed(() => action('preview', { href: '/preview/4', run: undefined })),
    secondary: computed(() => [
      action('view_online', { href: 'https://site.test', run: undefined }),
      action('archive'),
    ]),
    remove: computed(() => action('delete', { variant: 'danger-soft', danger: true })),
    refusing: ref(false),
    busy: computed(() => false),
    refuse: vi.fn(),
  };
}

const global = {
  provide: {
    [ADMIN_CONTEXT as symbol]: createAdminContext(bootstrap({ messages: { admin_app: {}, page: {} } })),
    [UI_LABELS as symbol]: labels,
  },
};

const texts = (elements: { text: () => string }[]): string[] => elements.map((element) => element.text());

describe('PageActionPanel', () => {
  it('place retour à côté de l’action la plus importante, les autres en dessous, la suppression à part', async () => {
    const actions = pageActions();
    const wrapper = mount(PageActionPanel, {
      props: {
        actions,
        formId: 'page-form',
        meta: [{ name: 'author', label: 'Auteur', value: 'admin' }],
      },
      global,
    });
    const panel = wrapper.findAll('section')[0];
    expect(wrapper.get('aside').attributes('aria-label')).toBe('page.actions.panel');
    expect(panel.get('[role="status"]').text()).toBe('Enregistré');
    expect(texts(panel.findAll('button, a'))).toEqual([
      'page.actions.back',
      'publish',
      'save',
      'preview',
      'view_online',
      'archive',
      'delete',
    ]);
    expect(panel.get('button[type="submit"]').attributes('form')).toBe('page-form');
    expect(panel.find('hr').exists()).toBe(true);
    expect(panel.get('a[href="https://site.test"]').attributes('target')).toBe('_blank');

    await panel
      .findAll('button')
      .find((button) => button.text() === 'archive')!
      .trigger('click');
    expect(actions.secondary.value[1].run).toHaveBeenCalled();
    await panel.findAll('button')[0].trigger('click');
    expect(actions.back).toHaveBeenCalled();

    const meta = wrapper.findAll('section')[1];
    expect(meta.get('dt').text()).toBe('Auteur');
    expect(meta.get('dd').text()).toBe('admin');
  });
});

describe('PageActionBar', () => {
  it('garde aperçu et actions principales en boutons, le reste dans le menu « Plus »', async () => {
    const actions = pageActions();
    const wrapper = mount(PageActionBar, { props: { actions, formId: 'page-form' }, global, attachTo: document.body });
    expect(texts(wrapper.findAll('a, button[type="submit"], button:not([aria-haspopup])'))).toEqual([
      'page.actions.back',
      'preview',
      'save',
      'publish',
    ]);
    await wrapper.get('button[aria-haspopup="menu"]').trigger('click');
    await nextTick();
    await nextTick();
    const items = [...document.querySelectorAll<HTMLElement>('[role="menuitem"]')];
    expect(items.map((item) => item.textContent?.trim())).toEqual(['view_online', 'archive', 'delete']);
    expect(document.querySelector('[role="menu"] [role="separator"], [role="menu"] hr')).not.toBeNull();
    items[2].click();
    expect(actions.remove.value!.run).toHaveBeenCalled();
  });
});
