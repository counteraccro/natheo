import { describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { createAdminMenu } from '@/vue/Composables/Admin/useAdminMenu';
import { useGlobalSearch, type GlobalSearch } from '@/vue/Composables/Admin/Search/useGlobalSearch';
import { bootstrap, itemOf, moduleOf } from '@tests/vue/Composables/Admin/support';
import type { ApiClient, ApiQuery } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminSearchResult } from '@/ts/Admin/Api/AdminSearchResult.type';

const Empty = { render: () => null };

const resultOf = (type: AdminSearchResult['type'], id: number): AdminSearchResult => ({
  type,
  id,
  title: `${type} ${id}`,
  excerpts: [],
  author: null,
  image: null,
  createdAt: null,
  updatedAt: null,
  publicUrl: null,
});

const totals: Record<string, number> = { page: 5, tag: 0, user: 1 };

async function setup(path: string) {
  const getCollection = vi.fn((resource: string, query: ApiQuery = {}) => {
    if (resource === '/admin/modules') {
      const members = [moduleOf('page'), moduleOf('tag'), moduleOf('user'), moduleOf('global_search')];
      return Promise.resolve({ members, total: members.length, page: 1, lastPage: 1 });
    }
    if (resource === '/admin/menu_items') {
      const members = [itemOf('page_index', { module: 'page', icon: 'M1' })];
      return Promise.resolve({ members, total: 1, page: 1, lastPage: 1 });
    }
    const type = String(query.type);
    const total = totals[type] ?? 0;
    const size = Math.min(total, Number(query.itemsPerPage));
    const members = Array.from({ length: size }, (_, index) => resultOf(type as AdminSearchResult['type'], index + 1));
    return Promise.resolve({ members, total, page: 1, lastPage: 1 });
  });
  const api = { getCollection } as unknown as ApiClient;
  const context = createAdminContext(bootstrap());
  Object.assign(context, { api, menu: createAdminMenu(api, '/admin/fr/') });
  await context.menu.load();
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/search', name: 'search', component: Empty },
      { path: '/pages/:id', name: 'page_edit', component: Empty },
    ],
  });
  await router.push(path);
  let search!: GlobalSearch;
  mount(
    defineComponent({
      setup() {
        search = useGlobalSearch();
        return () => h('div');
      },
    }),
    { global: { plugins: [router], provide: { [ADMIN_CONTEXT as symbol]: context } } }
  );
  await flushPromises();
  return { search, router, getCollection };
}

describe('useGlobalSearch', () => {
  it('lit trois résultats et le nombre de chaque type visible, sans les types vides', async () => {
    const { search, getCollection } = await setup('/search?q=api');
    expect(search.hits.value.map((group) => [group.view.type, group.total, group.items.length])).toEqual([
      ['page', 5, 3],
      ['user', 1, 1],
    ]);
    expect(search.misses.value.map((view) => view.type)).toEqual(['tag']);
    expect(search.total.value).toBe(6);
    expect(getCollection).toHaveBeenCalledWith('/admin/search_results', { q: 'api', type: 'page', itemsPerPage: 3 });
    expect(getCollection).not.toHaveBeenCalledWith('/admin/search_results', expect.objectContaining({ type: 'menu' }));
  });

  it('pagine le type choisi et le garde dans l’adresse', async () => {
    const { search, router } = await setup('/search?q=api');
    await search.setType('page');
    await flushPromises();
    expect(router.currentRoute.value.query).toEqual({ q: 'api', type: 'page' });
    expect(search.list.value).toHaveLength(5);
    await search.setPage(2);
    expect(router.currentRoute.value.query).toEqual({ q: 'api', type: 'page', page: '2' });
  });

  it('ne cherche pas un terme trop court', async () => {
    const { search, getCollection } = await setup('/search?q=a');
    expect(search.tooShort.value).toBe(true);
    expect(getCollection).not.toHaveBeenCalledWith('/admin/search_results', expect.anything());
  });

  it('ouvre un résultat dans son écran, un utilisateur sur sa page Twig', async () => {
    const { search } = await setup('/search?q=api');
    expect(search.linkOf(resultOf('page', 4))).toEqual({ name: 'page_edit', params: { id: 4 } });
    expect(search.linkOf(resultOf('media', 7))).toEqual({ name: 'media', query: { media: '7' } });
    expect(search.linkOf(resultOf('user', 2))).toBe('/admin/fr/user/update/2');
    expect(search.iconOf('page')).toBe('M1');
  });
});
