import { describe, expect, it } from 'vitest';
import { defineComponent, h } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter, type RouteRecordRaw } from 'vue-router';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useLayoutActions, type LayoutActions } from '@/vue/Composables/Admin/Layout/useLayoutActions';
import { bootstrap } from '@tests/vue/Composables/Admin/support';
import type { AdminBootstrap } from '@/ts/Admin/App/AdminBootstrap.type';

const Empty = { render: () => null };

async function setup(routes: RouteRecordRaw[], data: AdminBootstrap = bootstrap()) {
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/', component: Empty }, ...routes] });
  await router.push('/');
  let actions!: LayoutActions;
  mount(
    defineComponent({
      setup() {
        actions = useLayoutActions(data);
        return () => h('div');
      },
    }),
    { global: { plugins: [router], provide: { [ADMIN_CONTEXT as symbol]: createAdminContext(data) } } }
  );
  return { actions, router };
}

describe('useLayoutActions', () => {
  it('ouvre les résultats de la recherche et les notifications par le routeur', async () => {
    const { actions, router } = await setup([
      { path: '/search', name: 'search', component: Empty },
      { path: '/notifications', name: 'notifications', component: Empty },
    ]);

    await actions.submitSearch('  zorglub ');
    expect(router.currentRoute.value.fullPath).toBe('/search?q=zorglub');
    await actions.submitSearch('   ');
    expect(router.currentRoute.value.fullPath).toBe('/search?q=zorglub');

    await actions.openNotifications();
    await flushPromises();
    expect(router.currentRoute.value.name).toBe('notifications');
  });

  it('donne les non lues du démarrage, 0 quand les notifications sont arrêtées', async () => {
    expect((await setup([])).actions.unreadNotifications.value).toBe(2);
    const off = bootstrap();
    off.options.notifications = false;
    expect((await setup([], off)).actions.unreadNotifications.value).toBe(0);
  });
});
