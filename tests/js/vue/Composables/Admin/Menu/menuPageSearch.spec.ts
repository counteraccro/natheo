import { describe, expect, it, vi } from 'vitest';
import { createMenuPageSearch, pageOption } from '@/vue/Composables/Admin/Menu/menuPageSearch';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminPage } from '@/ts/Admin/Api/AdminPage.type';

const t = (key: string): string => key;

const page = (id: number): AdminPage => ({
  id,
  title: `P${id}`,
  status: 'publish',
  disabled: false,
  validationStatus: 'none',
  category: 'page',
  translations: [{ locale: 'fr', title: `P${id}`, slug: `p${id}` }],
  menus: [],
  updatedAt: null,
  permissions: { edit: true, disable: true, delete: true },
  menuLock: null,
});

describe('createMenuPageSearch', () => {
  it('cherche avec le signal et retrouve une page de la dernière réponse', async () => {
    const getCollection = vi.fn().mockResolvedValue({ members: [page(1)], total: 1, page: 1, lastPage: 1 });
    const finder = createMenuPageSearch({ getCollection } as unknown as ApiClient);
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
    const finder = createMenuPageSearch({ getCollection } as unknown as ApiClient);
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

describe('pageOption', () => {
  it('donne le titre, l’adresse dans la langue et le statut', () => {
    expect(pageOption(t, 'fr', page(3))).toEqual({
      value: 3,
      label: 'P3',
      description: '/fr/page/p3',
      badge: { label: 'menu.page_status.publish', tone: 'success' },
    });
  });
});
