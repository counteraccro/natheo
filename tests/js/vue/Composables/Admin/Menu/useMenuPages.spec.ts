import { describe, expect, it, vi } from 'vitest';
import { createMenuPages, lockReason } from '@/vue/Composables/Admin/Menu/useMenuPages';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminMenuPage } from '@/ts/Admin/Api/AdminMenu.type';
import type { AdminPage, AdminPageMenuLock } from '@/ts/Admin/Api/AdminPage.type';

const t = (key: string, params: Record<string, unknown> = {}): string =>
  Object.keys(params).length ? `${key} ${JSON.stringify(params)}` : key;

const page = (id: number, menuLock: AdminPageMenuLock | null = null, menus: AdminPage['menus'] = []): AdminPage => ({
  id,
  title: `P${id}`,
  status: 'publish',
  disabled: false,
  validationStatus: 'none',
  category: 'page',
  translations: [{ locale: 'fr', title: `P${id}`, slug: `p${id}` }],
  menus,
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
  menuLock,
});

function pagesWith(members: AdminPage[], attached: AdminMenuPage[] = []) {
  let pages = attached;
  const getCollection = vi.fn().mockResolvedValue({ members, total: members.length, page: 1, lastPage: 1 });
  const state = createMenuPages({
    api: { getCollection } as unknown as ApiClient,
    t,
    locale: 'fr',
    pages: () => pages,
    setPages: (list) => (pages = list),
    menuId: () => 3,
    position: () => 'header',
  });
  return { state, getCollection, pages: () => pages };
}

describe('createMenuPages', () => {
  it('cherche les pages sans celles déjà rattachées, refusées en dernier avec leur raison', async () => {
    const other = { id: 8, name: 'Haut', position: 'header' };
    const footer = { id: 9, name: 'Pied', position: 'footer' };
    const { state, getCollection } = pagesWith(
      [page(1, 'archived'), page(2), page(3, null, [other, footer]), page(4, null, [{ ...other, id: 3 }])],
      [{ id: 2, title: 'P2', status: 'publish', disabled: false, permissions: page(2).permissions, menuLock: null }]
    );

    const options = await state.search('p');

    expect(getCollection).toHaveBeenCalledWith('/admin/pages', { search: 'p', itemsPerPage: 8 }, { signal: undefined });
    expect(options.map((option) => [option.value, option.disabled, option.note])).toEqual([
      [3, false, 'menu.pages.other_menu {"name":"Haut"}'],
      [4, false, undefined],
      [1, true, 'menu.pages.lock_archived'],
    ]);
    expect(options[0].description).toBe('/fr/page/p3');
  });

  it('rattache une page trouvée en retenant le menu qu’elle quitte, la détache, refuse une page verrouillée', async () => {
    const { state, pages } = pagesWith([
      page(3, null, [{ id: 8, name: 'Haut', position: 'header' }]),
      page(5, 'pending'),
    ]);
    await state.search('p');

    state.attach(3);
    state.attach(5);

    expect(pages().map((item) => [item.id, item.menuLock])).toEqual([[3, null]]);
    expect(state.leaving.value.get(3)).toBe('Haut');
    state.detach(3);
    expect(pages()).toEqual([]);
    expect(state.leaving.value.size).toBe(0);
  });

  it('annonce les pages déplacées après l’enregistrement et oublie les menus quittés', async () => {
    const { state } = pagesWith([page(3, null, [{ id: 8, name: 'Haut', position: 'header' }])]);
    await state.search('p');
    state.attach(3);

    expect(state.saved([])).toBeNull();
    expect(state.leaving.value.size).toBe(0);
    expect(state.saved([{ id: 3, title: 'P3', menu: { id: 8, name: 'Haut', position: 'header' } }])).toEqual({
      title: 'menu.notify.pages_moved {"count":1}',
      text: 'menu.notify.page_moved {"title":"P3","menu":"Haut"}',
    });
  });

  it('donne la raison de chaque refus', () => {
    expect((['forbidden', 'archived', 'pending', 'validation'] as const).map((lock) => lockReason(t, lock))).toEqual([
      'menu.pages.lock_forbidden',
      'menu.pages.lock_archived',
      'menu.pages.lock_pending',
      'menu.pages.lock_validation',
    ]);
  });
});
