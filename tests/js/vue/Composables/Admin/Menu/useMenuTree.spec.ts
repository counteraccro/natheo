import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import {
  createMenuTree,
  dropPlacement,
  MENU_LINE_LEAVE_KEY,
  MENU_RESOURCE,
  moveTargets,
} from '@/vue/Composables/Admin/Menu/useMenuTree';
import { leaveGuard } from '@/vue/Composables/Admin/leaveGuard';
import { onResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';
import { notificationState } from '@/vue/Composables/Global/toast';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminMenuTreeElement } from '@/ts/Admin/Api/AdminMenu.type';

const t = (key: string, params: Record<string, unknown> = {}): string =>
  Object.keys(params).length ? `${key} ${JSON.stringify(params)}` : key;

const element = (id: number, children: AdminMenuTreeElement[] = [], position = 1): AdminMenuTreeElement => ({
  '@id': `/api/v2/admin/menu_elements/${id}`,
  id,
  position,
  disabled: false,
  target: '_self',
  layout: null,
  link: 'page',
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

/** Arbre 1 (2 (4), 5), 3 */
const initialTree = (): AdminMenuTreeElement[] => [
  element(1, [element(2, [element(4)], 1), element(5, [], 2)], 1),
  element(3, [], 2),
];

function treeOf(api: Record<string, unknown> = {}, confirmed = true, canPickPage = true) {
  const source = {};
  const confirm = vi.fn().mockResolvedValue(confirmed);
  const client = {
    get: vi.fn(async () => ({ elements: initialTree() })),
    patch: vi.fn().mockResolvedValue({}),
    delete: vi.fn().mockResolvedValue(undefined),
    ...api,
  } as unknown as ApiClient;
  const tree = createMenuTree(
    {
      api: client,
      t,
      confirm,
      menuId: 3,
      apiPrefix: '/api/v2',
      locales: ['fr', 'en', 'es'],
      source,
      menuType: () => 'header_menu_deroulant',
      canPickPage,
    },
    initialTree()
  );
  return { tree, client: client as unknown as Record<string, ReturnType<typeof vi.fn>>, confirm, source };
}

const ids = (list: AdminMenuTreeElement[]): unknown[] =>
  list.map((item) => (item.children.length ? [item.id, ids(item.children)] : item.id));

beforeEach(() => {
  notificationState.items.splice(0);
});
afterEach(() => leaveGuard.untrack(MENU_LINE_LEAVE_KEY));

describe('dropPlacement', () => {
  it('place avant, après ou dans la ligne survolée, sans compter l’élément déplacé', () => {
    const list = initialTree();
    expect(dropPlacement(list, 3, 2, 'before')).toEqual({ parentId: 1, position: 1 });
    expect(dropPlacement(list, 3, 2, 'after')).toEqual({ parentId: 1, position: 2 });
    expect(dropPlacement(list, 3, 2, 'into')).toEqual({ parentId: 2, position: 2 });
    expect(dropPlacement(list, 2, 5, 'after')).toEqual({ parentId: 1, position: 2 });
    expect(dropPlacement(list, 4, 2, 'into')).toEqual({ parentId: 2, position: 1 });
    expect(dropPlacement(list, 5, 3, 'before')).toEqual({ parentId: null, position: 2 });
  });

  it('refuse un dépôt sur l’élément lui-même ou dans un de ses descendants', () => {
    const list = initialTree();
    expect(dropPlacement(list, 1, 1, 'into')).toBeNull();
    expect(dropPlacement(list, 1, 4, 'after')).toBeNull();
    expect(dropPlacement(list, 2, 4, 'into')).toBeNull();
    expect(dropPlacement(list, 9, 4, 'into')).toBeNull();
  });
});

describe('moveTargets', () => {
  it('liste les parents possibles dans l’ordre de l’arbre, sans l’élément ni ses descendants', () => {
    const list = initialTree();
    expect(moveTargets(list, 2).map(({ element: item, depth }) => [item.id, depth])).toEqual([
      [1, 0],
      [5, 1],
      [3, 0],
    ]);
    expect(moveTargets(list, 1).map(({ element: item }) => item.id)).toEqual([3]);
  });
});

describe('createMenuTree : écritures de l’arbre', () => {
  it('range un élément sous un autre parent, relit l’arbre et l’annonce à la liste', async () => {
    const { tree, client, source } = treeOf();
    const changed = vi.fn();
    const stop = onResourceChange(MENU_RESOURCE, changed);

    await tree.move(tree.find(3)!.element, { parentId: 2, position: 1 });

    expect(client.patch).toHaveBeenCalledWith('/api/v2/admin/menu_elements/3', {
      parent: '/api/v2/admin/menu_elements/2',
      position: 1,
    });
    expect(client.get).toHaveBeenCalledWith('/admin/menus/3');
    expect(changed).toHaveBeenCalledWith({ ids: [3], source });
    expect(tree.savedAt.value).toBeInstanceOf(Date);
    expect(notificationState.items[0].title).toBe('menu.notify.element_moved_into {"label":"E2"}');
    stop();
  });

  it('donne le menu relu après une écriture, pour les informations du formulaire', async () => {
    const onMenuRead = vi.fn();
    const menu = { elements: initialTree(), elementCount: 4 };
    const client = {
      get: vi.fn().mockResolvedValue(menu),
      patch: vi.fn().mockResolvedValue({}),
    } as unknown as ApiClient;
    const tree = createMenuTree(
      {
        api: client,
        t,
        confirm: vi.fn(),
        menuId: 3,
        apiPrefix: '/api/v2',
        locales: ['fr'],
        source: {},
        menuType: () => 'header_menu_deroulant',
        onMenuRead,
      },
      initialTree()
    );

    await tree.toggle(tree.find(3)!.element);

    expect(onMenuRead).toHaveBeenCalledWith(menu);
  });

  it('affiche le nouvel ordre avant la réponse de l’API', async () => {
    let answer: (value: unknown) => void = () => undefined;
    const { tree } = treeOf({ patch: vi.fn(() => new Promise((resolve) => (answer = resolve))) });

    const moving = tree.move(tree.find(3)!.element, { parentId: 1, position: 1 });

    expect(ids(tree.elements.value)).toEqual([[1, [3, [2, [4]], 5]]]);
    expect(tree.find(1)!.element.children.map((item) => item.position)).toEqual([1, 2, 3]);
    answer({});
    await moving;
  });

  it('n’envoie que la position dans le même parent, rien pour un déplacement sur place', async () => {
    const { tree, client } = treeOf();
    await tree.move(tree.find(2)!.element, { parentId: 1, position: 1 });
    expect(client.patch).not.toHaveBeenCalled();

    await tree.move(tree.find(2)!.element, { parentId: 1, position: 2 });
    expect(client.patch).toHaveBeenCalledWith('/api/v2/admin/menu_elements/2', { position: 2 });
    expect(notificationState.items[0].title).toBe('menu.notify.element_moved {"position":2}');
  });

  it('remonte un élément juste après son parent, au premier niveau', async () => {
    const { tree, client } = treeOf();
    await tree.outdent(tree.find(5)!.element);
    expect(client.patch).toHaveBeenCalledWith('/api/v2/admin/menu_elements/5', { parent: null, position: 2 });
    expect(notificationState.items[0].title).toBe('menu.notify.element_moved_root');

    client.patch.mockClear();
    await tree.outdent(tree.find(3)!.element);
    expect(client.patch).not.toHaveBeenCalled();
  });

  it('masque un élément en annonçant ses sous-éléments, puis l’affiche', async () => {
    const { tree, client } = treeOf();
    await tree.toggle(tree.find(1)!.element);
    expect(client.patch).toHaveBeenCalledWith('/api/v2/admin/menu_elements/1', { disabled: true });
    expect(notificationState.items[0].title).toBe('menu.notify.element_hidden {"count":3}');

    const hidden = tree.find(3)!.element;
    hidden.disabled = true;
    await tree.toggle(hidden);
    expect(client.patch).toHaveBeenLastCalledWith('/api/v2/admin/menu_elements/3', { disabled: false });
  });

  it('demande confirmation avant de supprimer un élément et ses sous-éléments', async () => {
    const refused = treeOf({}, false);
    await refused.tree.remove(refused.tree.find(2)!.element);
    expect(refused.confirm).toHaveBeenCalledWith(
      expect.objectContaining({ message: 'menu.dialog.element_delete_text {"label":"E2","count":1}' })
    );
    expect(refused.client.delete).not.toHaveBeenCalled();

    const { tree, client } = treeOf();
    await tree.remove(tree.find(2)!.element);
    expect(client.delete).toHaveBeenCalledWith('/api/v2/admin/menu_elements/2');
    expect(notificationState.items[0].title).toBe('menu.notify.element_deleted {"count":1}');
  });

  it('ferme la ligne d’un sous-élément supprimé avec son parent, ou d’un nouvel élément ajouté dessous', async () => {
    const { tree } = treeOf();
    await tree.openElement(tree.find(4)!.element);
    await tree.remove(tree.find(2)!.element);
    expect(tree.line.value).toBeNull();

    await tree.openNew(4);
    await tree.remove(tree.find(1)!.element);
    expect(tree.line.value).toBeNull();

    await tree.openElement(tree.find(3)!.element);
    await tree.remove(tree.find(1)!.element);
    expect(tree.line.value?.id).toBe(3);
  });

  it('affiche l’erreur de l’API et relit l’arbre', async () => {
    const error = new ApiError(409, 'Conflit', 'Déjà supprimé', null);
    const { tree, client } = treeOf({ delete: vi.fn().mockRejectedValue(error) });
    await tree.remove(tree.find(3)!.element);
    expect(notificationState.items[0]).toMatchObject({ type: 'danger', title: 'Conflit', text: 'Déjà supprimé' });
    expect(client.get).toHaveBeenCalledOnce();
    expect(tree.savedAt.value).toBeNull();
  });
});

describe('createMenuTree : ligne ouverte', () => {
  it('ouvre une ligne à la fois et demande confirmation pour quitter une ligne modifiée', async () => {
    const { tree, confirm } = treeOf({}, false);
    await tree.openElement(tree.find(3)!.element);
    expect(tree.lineDirty.value).toBe(false);
    tree.line.value!.resource.data.value!.translations[0].label = 'Modifié';
    expect(tree.lineDirty.value).toBe(true);

    expect(await tree.openNew(null)).toBe(false);
    expect(confirm).toHaveBeenCalledWith(expect.objectContaining({ title: 'menu.dialog.leave_title' }));
    expect(tree.line.value?.id).toBe(3);
  });

  it('reprend la position et la version relues après un déplacement, sans marquer la ligne modifiée', async () => {
    const moved = initialTree();
    moved[1].position = 1;
    moved[1].version = '"v3-bis"';
    const { tree } = treeOf({ get: vi.fn().mockResolvedValue({ elements: moved }) });
    await tree.openElement(tree.find(3)!.element);

    await tree.move(tree.find(3)!.element, { parentId: null, position: 1 });

    const resource = tree.line.value!.resource;
    expect(resource.etag.value).toBe('"v3-bis"');
    expect(resource.data.value!.position).toBe(1);
    expect(tree.lineDirty.value).toBe(false);
  });

  it('crée un élément sous son parent avec les libellés dans l’ordre des langues', async () => {
    const postResource = vi.fn().mockResolvedValue({ data: { id: 9 }, etag: '"v1"' });
    const { tree, client } = treeOf({ postResource });
    await tree.openNew(2);
    tree.setMode('url');
    const data = tree.line.value!.resource.data.value!;
    data.translations = [
      { locale: 'es', label: 'Contacto', url: 'https://es.example' },
      { locale: 'fr', label: 'Contact', url: 'https://fr.example' },
    ];

    await tree.saveLine();

    expect(postResource).toHaveBeenCalledWith('/admin/menu_elements', {
      link: 'url',
      translations: [
        { locale: 'fr', label: 'Contact', url: 'https://fr.example' },
        { locale: 'en', label: '', url: '' },
        { locale: 'es', label: 'Contacto', url: 'https://es.example' },
      ],
      page: null,
      target: '_self',
      menu: '/api/v2/admin/menus/3',
      parent: '/api/v2/admin/menu_elements/2',
    });
    expect(tree.line.value).toBeNull();
    expect(client.get).toHaveBeenCalledOnce();
    expect(notificationState.items[0].title).toBe('menu.notify.element_created');
  });

  it('rend la page quittée au retour sur « Page du site », même après « Lien externe » puis « Aucun lien »', async () => {
    const { tree } = treeOf();
    await tree.openElement(tree.find(3)!.element);
    tree.setMode('url');
    expect(tree.line.value!.resource.data.value!.page).toBeNull();
    tree.setMode('none');
    tree.setMode('page');
    expect(tree.line.value!.resource.data.value!.page?.id).toBe(7);
  });

  it('enregistre un élément sans lien, sans page ni adresse', async () => {
    const patchResource = vi.fn().mockResolvedValue({ data: element(3), etag: '"v3-bis"' });
    const { tree } = treeOf({ patchResource });
    await tree.openElement(tree.find(3)!.element);
    tree.setMode('none');
    expect(tree.lineDirty.value).toBe(true);

    await tree.saveLine();

    expect(patchResource).toHaveBeenCalledWith(
      '/admin/menu_elements/3',
      expect.objectContaining({
        link: 'none',
        page: null,
        translations: ['fr', 'en', 'es'].map((locale) => ({ locale, label: 'E3', url: null })),
      }),
      { ifMatch: '"v3"' }
    );
  });

  it('ouvre un élément sans lien sur « Aucun lien »', async () => {
    const { tree } = treeOf();
    await tree.openElement({ ...tree.find(3)!.element, link: 'none', page: null });
    expect(tree.line.value!.mode.value).toBe('none');
  });

  it('ouvre un nouvel élément sur « Lien externe » quand aucune page ne peut être cherchée', async () => {
    const { tree } = treeOf({}, true, false);
    await tree.openNew(null);
    expect(tree.line.value!.mode.value).toBe('url');
    expect(tree.line.value!.resource.data.value!.link).toBe('url');
  });

  it('garde la ligne ouverte en conflit (412), puis la relit avec la nouvelle version', async () => {
    const patchResource = vi.fn().mockRejectedValue(new ApiError(412, 'Modifié ailleurs'));
    const { tree, client } = treeOf({ patchResource });
    const fresh = { ...element(3, [], 2), label: 'Changé ailleurs', children: undefined };
    client.getResource = vi.fn().mockResolvedValue({ data: fresh, etag: '"v3-new"' });
    await tree.openElement(tree.find(3)!.element);

    await tree.saveLine();

    expect(patchResource).toHaveBeenCalledWith('/admin/menu_elements/3', expect.any(Object), { ifMatch: '"v3"' });
    expect(tree.line.value?.resource.conflict.value).toBe(true);
    expect(notificationState.items[0].type).toBe('warning');
    await tree.saveLine();
    expect(patchResource).toHaveBeenCalledOnce();

    await tree.reloadLine();
    const resource = tree.line.value!.resource;
    expect(resource.conflict.value).toBe(false);
    expect(resource.etag.value).toBe('"v3-new"');
    expect(resource.data.value!.label).toBe('Changé ailleurs');
  });
});

describe('createMenuTree : mise en page du sous-menu', () => {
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
