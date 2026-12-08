import { describe, expect, it } from 'vitest';
import { defineComponent, h, type PropType } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import DashboardScreen from '@/vue/Components/Admin/App/DashboardScreen.vue';
import DashboardBlockFrame from '@/vue/Components/Admin/App/DashboardBlockFrame.vue';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { ADMIN_THEME } from '@/vue/Composables/Admin/Screen/adminTheme';
import { createAdminMenu } from '@/vue/Composables/Admin/useAdminMenu';
import { DASHBOARD_BLOCKS, blockComponent } from '@/vue/Composables/Admin/Dashboard/dashboardBlocks';
import { bootstrap, itemOf, menuApi, moduleOf } from '@tests/vue/Composables/Admin/support';
import type { DashboardBlock, DashboardScreenState } from '@/ts/Admin/Dashboard/DashboardBlock.type';
import type { AdminTheme } from '@/ts/Admin/Theme/AdminTheme.type';

const Content = defineComponent({
  props: { block: { type: Object as PropType<DashboardBlock>, required: true } },
  setup: (props) => () =>
    h(DashboardBlockFrame, { block: props.block, title: 'Titre ' + props.block.id, count: 3 }, () => 'contenu'),
});

const theme = {
  id: 'test',
  layout: defineComponent({ render: () => null }),
  notFound: defineComponent({ render: () => null }),
  screens: {
    collection: defineComponent({ render: () => null }),
    form: defineComponent({ render: () => null }),
    dashboard: defineComponent({
      props: { screen: { type: Object as PropType<DashboardScreenState>, required: true } },
      setup: (props) => () =>
        h('main', [
          h('h1', props.screen.title),
          ...props.screen.blocks.map((block) => h(blockComponent(block), { block })),
        ]),
    }),
    dashboardBlock: defineComponent({
      props: { title: String, count: Number },
      setup:
        (props, { slots }) =>
        () =>
          h('section', [h('h2', `${props.title} (${props.count})`), slots.default?.()]),
    }),
  },
} as AdminTheme;

describe('DashboardScreen', () => {
  it('donne au thème les blocs des modules visibles, dans leur cadre', async () => {
    const context = createAdminContext(bootstrap());
    const { api } = menuApi([moduleOf('dashboard'), moduleOf('page')], [itemOf('dashboard')]);
    Object.assign(context, { menu: createAdminMenu(api, '/admin/fr/') });
    await context.menu.load();
    const blocks: DashboardBlock[] = [
      { id: 'page_last', module: 'page', component: Content, position: 2, size: 'half', domains: [] },
      { id: 'statistics', module: 'dashboard', component: Content, position: 1, size: 'full', domains: [] },
      { id: 'tag_last', module: 'tag', component: Content, position: 0, size: 'half', domains: [] },
    ];

    const wrapper = mount(DashboardScreen, {
      props: { title: 'Tableau de bord', description: 'Activité', icon: 'dashboard' },
      global: {
        provide: {
          [ADMIN_CONTEXT as symbol]: context,
          [ADMIN_THEME as symbol]: theme,
          [DASHBOARD_BLOCKS as symbol]: blocks,
        },
      },
    });
    await flushPromises();

    expect(wrapper.find('h1').text()).toBe('Tableau de bord');
    expect(wrapper.findAll('h2').map((title) => title.text())).toEqual(['Titre statistics (3)', 'Titre page_last (3)']);
    expect(wrapper.text()).toContain('contenu');
    expect(context.page.value).toEqual({ title: 'Tableau de bord', icon: 'dashboard' });
  });
});
