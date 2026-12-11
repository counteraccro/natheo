import { describe, expect, it } from 'vitest';
import { defineComponent } from 'vue';
import {
  blockComponent,
  dashboardBlocksOf,
  visibleDashboardBlocks,
} from '@/vue/Composables/Admin/Dashboard/dashboardBlocks';
import { defineAdminModule } from '@/vue/Composables/Admin/defineAdminModule';
import { createCan } from '@/vue/Composables/Admin/useCan';
import { bootstrap } from '@tests/vue/Composables/Admin/support';
import type { AdminMenu } from '@/vue/Composables/Admin/useAdminMenu';
import type { DashboardBlockContext } from '@/ts/Admin/Dashboard/DashboardBlock.type';

const Block = defineComponent({ render: () => null });

const modules = [
  defineAdminModule({
    id: 'page',
    domains: ['page'],
    routes: [],
    dashboard: [
      { id: 'page_last', component: Block, operation: 'admin_page_get_collection', position: 60, size: 'half' },
      {
        id: 'page_pending',
        component: Block,
        position: 30,
        size: 'half',
        visible: ({ bootstrap: data }) => data.options.pageValidation,
      },
    ],
  }),
  defineAdminModule({
    id: 'dashboard',
    routes: [],
    dashboard: [
      { id: 'statistics', component: Block, position: 20, size: 'full' },
      { id: 'guide', component: Block, position: 20, size: 'full' },
    ],
  }),
  defineAdminModule({
    id: 'tag',
    routes: [],
    dashboard: [{ id: 'tag_last', component: Block, position: 1, size: 'half' }],
  }),
  defineAdminModule({
    id: 'design_system',
    debug: true,
    routes: [],
    dashboard: [{ id: 'debug', component: Block, position: 1, size: 'half' }],
  }),
];

function menuWith(visible: string[], operations: string[]): Pick<AdminMenu, 'isModuleVisible' | 'hasOperation'> {
  return { isModuleVisible: (id) => visible.includes(id), hasOperation: (name) => operations.includes(name) };
}

function contextWith(pageValidation: boolean): DashboardBlockContext {
  const data = bootstrap();
  data.options.pageValidation = pageValidation;
  const menu = menuWith([], []);
  return { bootstrap: data, can: createCan(data.user.roles, menu as AdminMenu), menu };
}

describe('dashboardBlocks', () => {
  it('rassemble les blocs des modules avec leur module et ses domaines, sans les outils de dev', () => {
    const blocks = dashboardBlocksOf(modules);
    expect(blocks.map((block) => [block.id, block.module, block.domains])).toEqual([
      ['page_last', 'page', ['page']],
      ['page_pending', 'page', ['page']],
      ['statistics', 'dashboard', []],
      ['guide', 'dashboard', []],
      ['tag_last', 'tag', []],
    ]);
  });

  it('garde les blocs des modules visibles dont l’opération et la règle passent, par position puis identifiant', () => {
    const blocks = dashboardBlocksOf(modules);
    const menu = menuWith(['page', 'dashboard'], ['admin_page_get_collection']);
    expect(visibleDashboardBlocks(blocks, menu, contextWith(true)).map((block) => block.id)).toEqual([
      'guide',
      'statistics',
      'page_pending',
      'page_last',
    ]);
    expect(
      visibleDashboardBlocks(blocks, menuWith(['page', 'dashboard'], []), contextWith(false)).map((block) => block.id)
    ).toEqual(['guide', 'statistics']);
  });

  it('crée une seule fois le composant d’un bloc', () => {
    const block = dashboardBlocksOf(modules)[0];
    const lazy = { ...block, component: () => Promise.resolve(Block) };
    expect(blockComponent(lazy)).toBe(blockComponent({ ...lazy }));
  });
});
