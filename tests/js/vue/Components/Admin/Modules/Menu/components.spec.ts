import { describe, expect, it, vi } from 'vitest';
import { ref } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import MenuLayoutField from '@admin/Modules/Menu/MenuLayoutField.vue';
import MenuDefaultsAlert from '@admin/Modules/Menu/MenuDefaultsAlert.vue';
import MenuLayoutThumbnail from '@admin/Modules/Menu/MenuLayoutThumbnail.vue';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { notifyResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';
import { UI_LABELS } from '@/vue/Composables/Admin/Ui/useUiLabels';
import { bootstrap } from '@tests/vue/Composables/Admin/support';
import { labels } from '@tests/vue/Components/Admin/Ui/support';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { CollectionScreenState } from '@/ts/Admin/Screen/CollectionScreen.type';
import type { FormScreenState } from '@/ts/Admin/Screen/FormScreen.type';
import type { AdminMenu } from '@/ts/Admin/Api/AdminMenu.type';

const t = (key: string, params: Record<string, unknown> = {}): string =>
  Object.keys(params).length ? `${key} ${JSON.stringify(params)}` : key;

function globalWith(api: object = {}) {
  const context = { ...createAdminContext(bootstrap()), t, api: api as ApiClient };
  return { provide: { [ADMIN_CONTEXT as symbol]: context, [UI_LABELS as symbol]: labels } };
}

describe('MenuLayoutField', () => {
  const formScreen = (values: { canEdit?: boolean; isNew?: boolean } = {}) =>
    ({
      canEdit: ref(values.canEdit ?? true),
      isNew: ref(values.isNew ?? false),
      resource: { etag: ref('"v1"') },
    }) as unknown as FormScreenState<AdminMenu>;

  const mountField = (data: Partial<AdminMenu>, screen = formScreen()) =>
    mount(MenuLayoutField, {
      props: { data, screen, position: data.position, type: data.type },
      global: globalWith(),
    });

  it('propose les types de la position et garde le type existant à la nouvelle position', async () => {
    const wrapper = mountField({ position: 'left', type: 'left_right_side_bar_accordeon', pageCount: 0 });
    const groups = wrapper.findAll('[role="radiogroup"]');
    expect(groups[0].findAll('input').map((input) => input.attributes('value'))).toEqual([
      'header',
      'left',
      'right',
      'footer',
    ]);
    expect(groups[1].findAll('input').map((input) => input.attributes('value'))).toEqual([
      'left_right_side_bar',
      'left_right_side_bar_accordeon',
    ]);
    expect((groups[1].findAll('input')[1].element as HTMLInputElement).checked).toBe(true);

    await groups[0].findAll('input')[2].trigger('change');
    expect(wrapper.emitted('update:position')).toEqual([['right']]);
    expect(wrapper.emitted('update:type')).toEqual([['left_right_side_bar_accordeon']]);

    await groups[0].findAll('input')[3].trigger('change');
    expect(wrapper.emitted('update:type')![1]).toEqual(['footer_colonnes']);
  });

  it('prévient que les pages rattachées changent de menu quand la position change', async () => {
    const wrapper = mountField({ position: 'header', type: 'header_menu_deroulant', pageCount: 2 });
    expect(wrapper.text()).not.toContain('menu.editor.position_pages_help');
    await wrapper.setProps({ position: 'footer', type: 'footer_colonnes' });
    expect(wrapper.text()).toContain('menu.editor.position_pages_help');
  });

  it('ne se modifie pas sans le droit', () => {
    const wrapper = mountField({ position: 'header', type: 'header_side_bar' }, formScreen({ canEdit: false }));
    expect(wrapper.findAll('input').every((input) => (input.element as HTMLInputElement).disabled)).toBe(true);
  });
});

describe('MenuLayoutThumbnail', () => {
  it('dessine une colonne par colonne du grand menu et place le menu de côté du bon côté', () => {
    const mega = mount(MenuLayoutThumbnail, {
      props: { type: 'header_menu_deroulant_big_menu_3_colonnes', position: 'header' },
    });
    const columns = mega.findAll('rect').filter((rect) => rect.attributes('y') === '27');
    expect(columns).toHaveLength(3);
    const right = mount(MenuLayoutThumbnail, { props: { type: 'left_right_side_bar', position: 'right' } });
    expect(right.findAll('rect')[1].attributes('x')).toBe('78');
  });
});

describe('MenuDefaultsAlert', () => {
  const listScreen = { descriptor: { resource: '/admin/menus' } } as unknown as CollectionScreenState<AdminMenu>;
  const counts = (values: Record<string, number>) => ({
    members: Object.entries(values).map(([position, count]) => ({ position, count })),
  });

  it('signale les zones sans menu par défaut, les deux côtés comptant ensemble, et se recharge après une écriture', async () => {
    const getCollection = vi
      .fn()
      .mockResolvedValueOnce(counts({ header: 0, left: 0, right: 1, footer: 0 }))
      .mockResolvedValueOnce(counts({ header: 1, left: 1, right: 0, footer: 1 }));
    const wrapper = mount(MenuDefaultsAlert, { props: { screen: listScreen }, global: globalWith({ getCollection }) });
    await flushPromises();
    expect(getCollection).toHaveBeenCalledWith('/admin/menu_default_counts');
    expect(wrapper.text()).toContain('menu.alert.missing_title {"count":2}');
    expect(wrapper.findAll('li').map((item) => item.text())).toEqual([
      'menu.alert.missing_header',
      'menu.alert.missing_footer',
    ]);

    notifyResourceChange('/admin/menus', { ids: [1] });
    await flushPromises();
    expect(wrapper.find('[role]').exists()).toBe(false);
    wrapper.unmount();
  });

  it('signale une position qui a plusieurs menus par défaut', async () => {
    const getCollection = vi.fn().mockResolvedValue(counts({ header: 2, left: 1, right: 0, footer: 1 }));
    const wrapper = mount(MenuDefaultsAlert, { props: { screen: listScreen }, global: globalWith({ getCollection }) });
    await flushPromises();
    expect(wrapper.text()).not.toContain('menu.alert.missing_title');
    expect(wrapper.findAll('li').map((item) => item.text())).toEqual([
      'menu.alert.multiple_line {"position":"menu.position.header","count":2}',
    ]);
    wrapper.unmount();
  });

  it('ne montre rien quand les nombres ne se lisent pas', async () => {
    const getCollection = vi.fn().mockRejectedValue(new Error('réseau'));
    const wrapper = mount(MenuDefaultsAlert, { props: { screen: listScreen }, global: globalWith({ getCollection }) });
    await flushPromises();
    expect(wrapper.html()).toBe('<!--v-if-->');
    wrapper.unmount();
  });
});
