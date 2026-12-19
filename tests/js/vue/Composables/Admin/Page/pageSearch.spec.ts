import { describe, expect, it, vi } from 'vitest';
import { canSearchPages, createPageSearch, createPageTitles } from '@/vue/Composables/Admin/Page/pageSearch';
import type { AdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminPage } from '@/ts/Admin/Api/AdminPage.type';

const page = (id: number): AdminPage => ({
  id,
  title: `P${id}`,
  status: 'publish',
  disabled: false,
  validationStatus: 'none',
  category: 'page',
  translations: [{ locale: 'fr', title: `P${id}`, slug: `p${id}` }],
  menus: [],
  landingPage: false,
  hasDraft: false,
  tags: [],
  author: null,
  readCount: 0,
  commentCount: 0,
  validation: null,
  createdAt: null,
  updatedAt: null,
  permissions: { edit: true, disable: true, delete: true },
  menuLock: null,
});

describe('createPageSearch', () => {
  it('cherche avec le signal et retrouve une page de la dernière réponse', async () => {
    const getCollection = vi.fn().mockResolvedValue({ members: [page(1)], total: 1, page: 1, lastPage: 1 });
    const finder = createPageSearch({ getCollection } as unknown as ApiClient);
    const controller = new AbortController();

    expect(await finder.search('p', controller.signal)).toEqual([page(1)]);
    expect(getCollection).toHaveBeenCalledWith(
      '/admin/pages',
      { search: 'p', itemsPerPage: 8 },
      { signal: controller.signal }
    );
    expect(finder.find(1)?.id).toBe(1);
  });

  it('garde les pages de la recherche suivante quand une réponse abandonnée arrive après elle', async () => {
    let answerFirst: (value: unknown) => void = () => {};
    const getCollection = vi
      .fn()
      .mockReturnValueOnce(new Promise((resolve) => (answerFirst = resolve)))
      .mockResolvedValueOnce({ members: [page(2)], total: 1, page: 1, lastPage: 1 });
    const finder = createPageSearch({ getCollection } as unknown as ApiClient);
    const first = new AbortController();

    const late = finder.search('a', first.signal);
    first.abort();
    await finder.search('ab', new AbortController().signal);
    answerFirst({ members: [page(1)], total: 1, page: 1, lastPage: 1 });
    await late;

    expect(finder.find(2)?.id).toBe(2);
    expect(finder.find(1)).toBeUndefined();
  });
});

describe('createPageTitles', () => {
  it('lit chaque page une seule fois, une page introuvable comprise', async () => {
    const get = vi.fn((path: string) =>
      path.endsWith('/2') ? Promise.reject(new Error('404')) : Promise.resolve(page(1))
    );
    const titles = createPageTitles({ get } as unknown as ApiClient);

    await titles.load([1, 2, 1]);
    await titles.load([1, 2]);

    expect(get).toHaveBeenCalledTimes(2);
    expect(get).toHaveBeenCalledWith('/admin/pages/1');
    expect(titles.get(1)).toBe('P1');
    expect(titles.get(2)).toBeUndefined();
  });
});

describe('canSearchPages', () => {
  const context = (visible: boolean, allowed: boolean) =>
    ({
      menu: { isModuleVisible: () => visible },
      can: { canOperation: () => allowed },
    }) as unknown as AdminContext;

  it('demande le module Pages visible et la liste permise', () => {
    expect(canSearchPages(context(true, true))).toBe(true);
    expect(canSearchPages(context(false, true))).toBe(false);
    expect(canSearchPages(context(true, false))).toBe(false);
    expect(canSearchPages(null)).toBe(false);
  });
});
