import { afterEach, describe, expect, it, vi } from 'vitest';
import { createMenuTree, MENU_LINE_LEAVE_KEY } from '@/vue/Composables/Admin/Menu/useMenuTree';
import { leaveGuard } from '@/vue/Composables/Admin/leaveGuard';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminMenuTreeElement } from '@/ts/Admin/Api/AdminMenu.type';

const t = (key: string): string => key;

const element = (id: number, children: AdminMenuTreeElement[] = []): AdminMenuTreeElement => ({
  '@id': `/api/v2/admin/menu_elements/${id}`,
  id,
  position: 1,
  disabled: false,
  target: '_self',
  layout: null,
  label: `E${id}`,
  translations: ['fr', 'en', 'es'].map((locale) => ({ locale, label: `E${id}`, url: null })),
  page: {
    id: 7,
    title: 'Accueil',
    status: 'publish',
    disabled: false,
    category: 'page',
    translations: [{ locale: 'fr', title: 'Accueil', slug: 'accueil' }],
  },
  version: `"v${id}"`,
  children,
});

function treeWith(menuType: string) {
  const client = {
    get: vi.fn().mockResolvedValue({ elements: [] }),
    patchResource: vi.fn(async (_path: string, body: object) => ({ data: { id: 1, ...body }, etag: '"v2"' })),
  } as unknown as ApiClient;
  const tree = createMenuTree(
    {
      api: client,
      t,
      confirm: vi.fn().mockResolvedValue(true),
      menuId: 3,
      apiPrefix: '/api/v2',
      locales: ['fr', 'en', 'es'],
      source: {},
      menuType: () => menuType,
    },
    [element(1, [element(2)]), element(3)]
  );
  return { tree, patch: (client as unknown as Record<string, ReturnType<typeof vi.fn>>).patchResource };
}

afterEach(() => leaveGuard.untrack(MENU_LINE_LEAVE_KEY));

describe('createMenuTree', () => {
  it('ouvre un élément lu dans l’arbre réactif sans relire l’API, avec une copie de sa page', async () => {
    const { tree } = treeWith('header_menu_deroulant');
    const first = tree.elements.value[0];

    expect(await tree.openElement(first)).toBe(true);

    const data = tree.line.value?.resource.data.value;
    expect(data?.page?.title).toBe('Accueil');
    data!.page!.title = 'Modifiée';
    expect(first.page?.title).toBe('Accueil');
  });

  it('envoie la mise en page du sous-menu d’un élément de premier niveau d’un menu déroulant', async () => {
    const { tree, patch } = treeWith('header_menu_deroulant');
    await tree.openElement(tree.elements.value[0]);
    expect(tree.lineLayout.value).toBe(true);
    tree.line.value!.resource.data.value!.layout = 'header_menu_deroulant_big_menu_3_colonnes';

    await tree.saveLine();

    expect(patch.mock.calls[0][1]).toMatchObject({ layout: 'header_menu_deroulant_big_menu_3_colonnes' });
  });

  it('n’envoie pas la mise en page sans sous-menu : élément sans sous-élément, sous-élément, menu qui ne l’admet pas', async () => {
    const leaf = treeWith('header_menu_deroulant');
    await leaf.tree.openElement(leaf.tree.elements.value[1]);
    expect(leaf.tree.lineLayout.value).toBe(false);
    await leaf.tree.saveLine();
    expect(leaf.patch.mock.calls[0][1]).not.toHaveProperty('layout');

    const created = treeWith('header_menu_deroulant');
    await created.tree.openNew(null);
    expect(created.tree.lineLayout.value).toBe(false);

    const child = treeWith('header_menu_deroulant');
    await child.tree.openElement(child.tree.elements.value[0].children[0]);
    expect(child.tree.lineLayout.value).toBe(false);
    await child.tree.saveLine();
    expect(child.patch.mock.calls[0][1]).not.toHaveProperty('layout');

    const footer = treeWith('footer_colonnes');
    await footer.tree.openElement(footer.tree.elements.value[0]);
    expect(footer.tree.lineLayout.value).toBe(false);
    await footer.tree.saveLine();
    expect(footer.patch.mock.calls[0][1]).not.toHaveProperty('layout');
  });
});
