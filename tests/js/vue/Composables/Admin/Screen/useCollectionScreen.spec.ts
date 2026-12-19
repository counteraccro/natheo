import { describe, expect, it, vi } from 'vitest';
import { flushPromises } from '@vue/test-utils';
import { createAdminCollection, SELECT_ALL_LIMIT } from '@/vue/Composables/Admin/useAdminCollection';
import { nextTick, reactive, ref } from 'vue';
import {
  bindListQuery,
  createCollectionScreen,
  filtersFromQuery,
  listStateFromQuery,
  listStateToQuery,
  runPool,
} from '@/vue/Composables/Admin/Screen/useCollectionScreen';
import { defineCollectionScreen } from '@/vue/Composables/Admin/Screen/defineScreen';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import * as toast from '@/vue/Composables/Global/toast';
import { onResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminCan } from '@/vue/Composables/Admin/useCan';

type Tag = {
  id: number;
  label: string;
  disabled: boolean;
  pageCount: number;
  permissions: { edit: boolean; disable: boolean; delete: boolean };
};

const all = { edit: true, disable: true, delete: true };
const tag = (id: number, values: Partial<Tag> = {}): Tag => ({
  id,
  label: 'Tag ' + id,
  disabled: false,
  pageCount: 0,
  permissions: all,
  ...values,
});

const descriptor = defineCollectionScreen<Tag>({
  resource: '/admin/tags',
  read: { operation: 'admin_tag_get_collection' },
  title: 'tag.index.title',
  columns: [
    { key: 'id', label: 'tag.index.column_id', sortable: true },
    { key: 'pageCount', label: 'tag.index.column_pages', type: 'number' },
  ],
  create: { route: 'tag_new', label: 'tag.index.button_new', operation: 'admin_tag_post' },
  actions: [
    { type: 'edit', route: 'tag_edit', operation: 'admin_tag_patch' },
    { type: 'toggle', operation: 'admin_tag_patch' },
    { type: 'delete', operation: 'admin_tag_delete' },
  ],
  bulkActions: [
    { type: 'disable', operation: 'admin_tag_patch' },
    { type: 'delete', operation: 'admin_tag_delete' },
  ],
  rowLabel: (row) => row.label,
  deletable: (row) => row.pageCount === 0,
  messages: {
    confirmDisable: 'tag.confirm.disable',
    confirmDelete: 'tag.confirm.delete',
    disabled: 'tag.notify.disabled',
    enabled: 'tag.notify.enabled',
    deleted: 'tag.notify.deleted',
  },
});

const t = (key: string, params: Record<string, unknown> = {}): string =>
  Object.keys(params).length ? `${key} ${JSON.stringify(params)}` : key;

function canWith(operations: string[]): AdminCan {
  return {
    canOperation: (name) => operations.includes(name),
    can: (action, operation, item) => operations.includes(operation) && item?.permissions?.[action] !== false,
    hasRole: () => false,
  };
}

/** Adresse de la liste, reprise par les liens vers ses éléments */
const LIST_QUERY = { search: 'été', page: '2' };

function screenWith(
  rows: Tag[],
  options: {
    operations?: string[];
    confirm?: boolean;
    api?: object;
    descriptor?: typeof descriptor;
    urls?: Record<string, string>;
  } = {}
) {
  const api = {
    getCollection: vi.fn().mockResolvedValue({ members: rows, total: rows.length, page: 1, lastPage: 1 }),
    patch: vi.fn().mockResolvedValue({}),
    delete: vi.fn().mockResolvedValue(undefined),
    post: vi.fn().mockResolvedValue({}),
    ...options.api,
  };
  const client = api as unknown as ApiClient;
  const collection = createAdminCollection<Tag>(client, '/admin/tags', { itemsPerPage: 10 });
  const confirm = vi.fn().mockResolvedValue(options.confirm ?? true);
  const router = {
    push: vi.fn(),
    resolve: vi.fn((to: { name: string; query?: Record<string, unknown> }) => ({
      href: `/admin/fr/${to.name}${to.query && Object.keys(to.query).length ? '?' + new URLSearchParams(to.query as Record<string, string>) : ''}`,
    })),
  };
  const screen = createCollectionScreen(options.descriptor ?? descriptor, {
    api: client,
    t,
    can: canWith(options.operations ?? ['admin_tag_post', 'admin_tag_patch', 'admin_tag_delete']),
    confirm,
    router,
    collection,
    locale: 'fr',
    listQuery: () => LIST_QUERY,
    urls: options.urls,
  });
  return { screen, api, confirm, router, collection };
}

describe('createCollectionScreen', () => {
  it('traduit les colonnes et montre les actions permises par les droits de chaque ligne', () => {
    const { screen } = screenWith([]);
    expect(screen.columns.map((column) => [column.label, column.align])).toEqual([
      ['tag.index.column_id', undefined],
      ['tag.index.column_pages', 'end'],
    ]);
    expect(screen.canCreate).toBe(true);
    expect(screen.createHref).toBe('/admin/fr/tag_new?search=%C3%A9t%C3%A9&page=2');
    expect(screen.canSql).toBe(false);
    expect(screen.actionsFor(tag(1)).map((action) => action.id)).toEqual(['edit', 'disable', 'delete']);
    expect(screen.actionsFor(tag(2, { disabled: true })).map((action) => action.id)).toEqual([
      'edit',
      'enable',
      'delete',
    ]);
    const readOnly = tag(3, { permissions: { edit: false, disable: false, delete: false } });
    expect(screen.actionsFor(readOnly).map((action) => action.id)).toEqual(['view']);
  });

  it('cache ce que les opérations du module ne permettent pas', () => {
    const { screen } = screenWith([], { operations: ['admin_tag_patch', 'admin_sql_query_post'] });
    expect(screen.canCreate).toBe(false);
    expect(screen.canSql).toBe(true);
    expect(screen.actionsFor(tag(1)).map((action) => action.id)).toEqual(['edit', 'disable']);
    expect(screen.bulkActions.map((action) => action.id)).toEqual(['disable']);
  });

  it("ouvre l'édition, confirme la désactivation et active sans confirmation", async () => {
    const notify = vi.spyOn(toast, 'notify');
    const { screen, api, confirm, router } = screenWith([tag(1)]);
    await screen.runAction('edit', tag(1));
    expect(router.push).toHaveBeenCalledWith({ name: 'tag_edit', params: { id: '1' }, query: LIST_QUERY });
    await screen.runAction('view', tag(2));
    expect(router.push).toHaveBeenLastCalledWith({ name: 'tag_edit', params: { id: '2' }, query: LIST_QUERY });

    await screen.runAction('disable', tag(1));
    expect(confirm).toHaveBeenCalledTimes(1);
    expect(api.patch).toHaveBeenLastCalledWith('/admin/tags/1', { disabled: true });
    expect(notify).toHaveBeenLastCalledWith('success', 'tag.notify.disabled {"label":"Tag 1"}');

    await screen.runAction('enable', tag(2, { disabled: true }));
    expect(confirm).toHaveBeenCalledTimes(1);
    expect(api.patch).toHaveBeenLastCalledWith('/admin/tags/2', { disabled: false });
  });

  it("ne supprime pas sans confirmation et montre l'erreur de l'API", async () => {
    const notify = vi.spyOn(toast, 'notify');
    const refused = new ApiError(409, 'Conflit', 'Tag utilisé', null);
    const { screen, api } = screenWith([tag(1)], { confirm: false });
    await screen.runAction('delete', tag(1));
    expect(api.delete).not.toHaveBeenCalled();

    const other = screenWith([tag(1)], { api: { delete: vi.fn().mockRejectedValue(refused) } });
    await other.screen.runAction('delete', tag(1));
    expect(notify).toHaveBeenLastCalledWith('danger', 'Conflit', 'Tag utilisé');
  });

  it('reprend le libellé et le texte de suppression du module', async () => {
    const worded = defineCollectionScreen<Tag>({
      ...descriptor,
      messages: { ...descriptor.messages, deleteDetail: 'tag.dialog.delete_detail', deleteLabel: 'tag.dialog.delete' },
    });
    const { screen, confirm } = screenWith([tag(1)], { confirm: false, descriptor: worded });
    expect(screen.actionsFor(tag(1)).find((action) => action.id === 'delete')?.label).toContain('tag.dialog.delete');
    await screen.runAction('delete', tag(1));
    expect(confirm).toHaveBeenCalledWith(
      expect.objectContaining({
        message: expect.stringContaining('tag.dialog.delete_detail'),
        confirmLabel: expect.stringContaining('tag.dialog.delete'),
      })
    );
  });

  it('supprime en groupe les éléments supprimables et résume le résultat', async () => {
    const notify = vi.spyOn(toast, 'notify');
    const rows = [tag(1), tag(2, { pageCount: 3 }), tag(3), tag(4, { permissions: { ...all, delete: false } })];
    const { screen, api, confirm, collection } = screenWith(rows, {
      api: {
        delete: vi
          .fn()
          .mockImplementation((path: string) =>
            path.endsWith('/3') ? Promise.reject(new Error('412')) : Promise.resolve()
          ),
      },
    });
    await collection.load();
    collection.selected.value = [1, 2, 3, 4];

    const result = await screen.runBulk('delete', [1, 2, 3, 4]);
    expect(confirm.mock.lastCall?.[0]).toMatchObject({ title: 'admin_app.screen.bulk_delete_title {"count":2}' });
    expect(api.delete).toHaveBeenCalledTimes(2);
    expect(result).toEqual({ done: 1, failed: 3 });
    expect(notify).toHaveBeenLastCalledWith('warning', 'admin_app.screen.bulk_result {"done":1,"failed":3}');
    expect(collection.selected.value).toEqual([]);
  });

  it('annonce ses écritures aux formulaires ouverts, éléments touchés et suppression', async () => {
    const changed = vi.fn();
    const stop = onResourceChange('/admin/tags', changed);
    const rows = [tag(1), tag(2), tag(3)];
    const { screen, collection } = screenWith(rows, {
      api: {
        delete: vi
          .fn()
          .mockImplementation((path: string) =>
            path.endsWith('/3') ? Promise.reject(new Error('412')) : Promise.resolve()
          ),
      },
    });
    await collection.load();

    await screen.runAction('disable', tag(1));
    expect(changed).toHaveBeenLastCalledWith({ ids: [1], deleted: false, source: collection });
    await screen.runAction('delete', tag(2));
    expect(changed).toHaveBeenLastCalledWith({ ids: [2], deleted: true, source: collection });
    await screen.runBulk('delete', [1, 3]);
    expect(changed).toHaveBeenLastCalledWith({ ids: [1], deleted: true, source: collection });
    stop();
  });

  it('ne désactive en groupe que les éléments encore actifs', async () => {
    const { screen, api, collection } = screenWith([tag(1), tag(2, { disabled: true })]);
    await collection.load();
    await screen.runBulk('disable', [1, 2]);
    expect(api.patch).toHaveBeenCalledTimes(1);
    expect(api.patch).toHaveBeenCalledWith('/admin/tags/1', { disabled: true });
  });

  it('ne propose pas de désactiver un élément que son état protège, ni en ligne ni en groupe', async () => {
    const protectedFirst = { ...descriptor, disableable: (row: Tag) => row.id !== 1 };
    const { screen, api, collection } = screenWith([tag(1), tag(2), tag(3, { disabled: true })], {
      descriptor: protectedFirst,
    });
    expect(screen.actionsFor(tag(1)).map((action) => action.id)).toEqual(['edit', 'delete']);
    expect(screen.actionsFor(tag(3, { disabled: true })).map((action) => action.id)).toEqual([
      'edit',
      'enable',
      'delete',
    ]);
    await collection.load();
    await screen.runBulk('disable', [1, 2, 3]);
    expect(api.patch).toHaveBeenCalledTimes(1);
    expect(api.patch).toHaveBeenCalledWith('/admin/tags/2', { disabled: true });
  });

  it('lie les filtres génériques à la collection', async () => {
    const { screen, api } = screenWith([]);
    screen.filter.status.value = 'disabled';
    screen.filter.author.value = 'me';
    await flushPromises();
    expect(api.getCollection.mock.lastCall?.[1]).toMatchObject({ status: 'disabled', author: 'me' });
    screen.filter.author.value = '';
    await flushPromises();
    expect(api.getCollection.mock.lastCall?.[1].author).toBeUndefined();
  });

  it('enregistre la requête SQL dans le gestionnaire', async () => {
    const { screen, api } = screenWith([]);
    await screen.saveSql('SELECT 1');
    expect(api.post).toHaveBeenCalledWith('/admin/sql_queries', { query: 'SELECT 1' });
    expect(screen.savedSql.value).toBe('SELECT 1');
  });

  it("n'enregistre qu'une fois la même requête, même sur un double clic", async () => {
    const { screen, api } = screenWith([]);
    await Promise.all([screen.saveSql('SELECT 1'), screen.saveSql('SELECT 1')]);
    await screen.saveSql('SELECT 1');
    expect(api.post).toHaveBeenCalledTimes(1);
    await screen.saveSql('SELECT 2');
    expect(api.post).toHaveBeenCalledTimes(2);
  });
});

type Comment = Tag & { status: string };
const comment = (id: number, status: string, values: Partial<Tag> = {}): Comment => ({ ...tag(id, values), status });
const Dialog = { name: 'ModerateDialog', render: () => null };
const commentScreen = defineCollectionScreen<Comment>({
  resource: '/admin/tags',
  read: { operation: 'admin_tag_get_collection' },
  title: 'comment.collection.title',
  columns: [],
  filters: [
    'author',
    {
      type: 'select',
      param: 'moderation',
      label: 'comment.filter.moderation',
      allLabel: 'comment.filter.moderation_all',
      options: [{ value: 'wait_validation', label: 'comment.status.wait_validation' }],
    },
    { type: 'query', param: 'pageId' },
  ],
  bulkActions: [
    {
      type: 'patch',
      id: 'validate',
      label: 'comment.bulk.validate',
      icon: 'check-circle',
      operation: 'admin_tag_patch',
      payload: { status: 'validate' },
      eligible: (row) => row.status !== 'validate',
      confirm: 'comment.bulk.validate_title',
    },
    {
      type: 'patch',
      id: 'moderate',
      label: 'comment.bulk.moderate',
      icon: 'ban',
      operation: 'admin_tag_patch',
      payload: { status: 'moderate' },
      dialog: Dialog,
    },
  ],
  rowLabel: (row) => row.label,
  messages: { authorMe: 'comment.filter.author_me' },
});

describe('filtres et actions groupées du module', () => {
  const withComments = (rows: Comment[], confirm = true) =>
    screenWith(rows as Tag[], { confirm, descriptor: commentScreen as unknown as typeof descriptor });

  it('traduit les filtres du module et les lie à la collection', async () => {
    const { screen, api } = withComments([]);
    expect(screen.authorOptions[1].label).toBe('comment.filter.author_me');
    expect(screen.selectFilters).toEqual([
      {
        param: 'moderation',
        label: 'comment.filter.moderation',
        options: [
          { value: '', label: 'comment.filter.moderation_all' },
          { value: 'wait_validation', label: 'comment.status.wait_validation' },
        ],
      },
    ]);
    screen.filter.moderation.value = 'wait_validation';
    screen.filter.pageId.value = '12';
    await flushPromises();
    expect(api.getCollection.mock.lastCall?.[1]).toMatchObject({ moderation: 'wait_validation', pageId: '12' });
  });

  it('envoie le corps de l’action aux seuls éléments modifiables et concernés, après confirmation', async () => {
    const rows = [
      comment(1, 'wait_validation'),
      comment(2, 'validate'),
      comment(3, 'moderate', { permissions: { ...all, edit: false } }),
    ];
    const { screen, api, confirm, collection } = withComments(rows);
    await collection.load();
    expect(screen.bulkActions.map((action) => [action.id, action.label])).toEqual([
      ['validate', 'comment.bulk.validate'],
      ['moderate', 'comment.bulk.moderate'],
    ]);

    const result = await screen.runBulk('validate', [1, 2, 3]);
    expect(confirm.mock.lastCall?.[0]).toMatchObject({
      title: 'comment.bulk.validate_title {"count":1}',
      message: 'admin_app.screen.bulk_kept {"kept":2}',
      confirmLabel: 'comment.bulk.validate',
    });
    expect(api.patch).toHaveBeenCalledTimes(1);
    expect(api.patch).toHaveBeenCalledWith('/admin/tags/1', { status: 'validate' });
    expect(result).toEqual({ done: 1, failed: 2 });
  });

  it('n’envoie rien sans confirmation', async () => {
    const { screen, api, collection } = withComments([comment(1, 'wait_validation')], false);
    await collection.load();
    expect(await screen.runBulk('validate', [1])).toBeNull();
    expect(api.patch).not.toHaveBeenCalled();
  });

  it('ouvre le dialogue du module et ajoute sa réponse au corps envoyé', async () => {
    const { screen, api, confirm, collection } = withComments([comment(1, 'wait_validation'), comment(2, 'validate')]);
    await collection.load();

    const running = screen.runBulk('moderate', [1, 2]);
    await nextTick();
    expect(screen.bulkDialog.value).toMatchObject({ component: Dialog, count: 2, kept: 0 });
    screen.answerBulkDialog({ moderationComment: 'Hors sujet' });
    expect(await running).toEqual({ done: 2, failed: 0 });
    expect(confirm).not.toHaveBeenCalled();
    expect(screen.bulkDialog.value).toBeNull();
    expect(api.patch).toHaveBeenCalledWith('/admin/tags/2', { status: 'moderate', moderationComment: 'Hors sujet' });
  });

  it('n’envoie rien quand le dialogue est annulé', async () => {
    const { screen, api, collection } = withComments([comment(1, 'wait_validation')]);
    await collection.load();
    const running = screen.runBulk('moderate', [1]);
    await nextTick();
    screen.answerBulkDialog(null);
    expect(await running).toBeNull();
    expect(api.patch).not.toHaveBeenCalled();
  });
});

describe('modification de ligne du module', () => {
  type Menu = Tag & { position: string; defaultMenu: boolean };
  const menu = (id: number, values: Partial<Menu> = {}): Menu => ({
    ...tag(id),
    position: 'header',
    defaultMenu: false,
    ...values,
  });
  const menuScreen = defineCollectionScreen<Menu>({
    ...(descriptor as unknown as ReturnType<typeof defineCollectionScreen<Menu>>),
    actions: [
      { type: 'edit', route: 'menu_edit', operation: 'admin_tag_patch' },
      {
        type: 'patch',
        id: 'default',
        label: 'menu.action.default',
        icon: 'check',
        operation: 'admin_tag_patch',
        payload: { defaultMenu: true },
        eligible: (row) => !row.defaultMenu && !row.disabled,
        confirm: 'menu.confirm.default',
        success: 'menu.notify.default',
        related: (row, rows) =>
          rows.filter((other) => other.defaultMenu && other.position === row.position).map((other) => other.id),
      },
      { type: 'toggle', operation: 'admin_tag_patch' },
    ],
  });
  const withMenus = (rows: Menu[], options: { confirm?: boolean; operations?: string[] } = {}) =>
    screenWith(rows as Tag[], { ...options, descriptor: menuScreen as unknown as typeof descriptor });

  it('montre l’action après l’édition, sur les lignes modifiables et concernées', () => {
    const { screen } = withMenus([]);
    const ids = (row: Menu) => screen.actionsFor(row as Tag).map((action) => action.id);
    expect(ids(menu(1))).toEqual(['edit', 'default', 'disable']);
    expect(screen.actionsFor(menu(1) as Tag)[1]).toEqual({
      id: 'default',
      label: 'menu.action.default',
      icon: 'check',
    });
    expect(ids(menu(2, { defaultMenu: true }))).toEqual(['edit', 'disable']);
    expect(ids(menu(3, { permissions: { ...all, edit: false } }))).toEqual(['view', 'disable']);
  });

  it('envoie le corps après confirmation, annonce la ligne et les autres éléments touchés, puis recharge', async () => {
    const rows = [menu(1, { defaultMenu: true }), menu(2), menu(3, { position: 'footer', defaultMenu: true })];
    const { screen, api, confirm, collection } = withMenus(rows);
    const notify = vi.spyOn(toast, 'notify');
    const changed = vi.fn();
    const stop = onResourceChange('/admin/tags', changed);
    await collection.load();
    api.getCollection.mockClear();

    await screen.runAction('default', rows[1] as Tag);
    expect(confirm.mock.lastCall?.[0]).toMatchObject({
      title: 'menu.confirm.default {"label":"Tag 2"}',
      confirmLabel: 'menu.action.default',
    });
    expect(api.patch).toHaveBeenCalledWith('/admin/tags/2', { defaultMenu: true });
    expect(changed).toHaveBeenCalledWith({ ids: [2, 1], deleted: false, source: collection });
    expect(notify).toHaveBeenCalledWith('success', 'menu.notify.default {"label":"Tag 2"}');
    expect(api.getCollection).toHaveBeenCalledOnce();
    stop();
    notify.mockRestore();
  });

  it('n’envoie rien sans confirmation ni sur une ligne qui n’est pas concernée', async () => {
    const { screen, api, collection } = withMenus([menu(1), menu(2, { defaultMenu: true })], { confirm: false });
    await collection.load();
    await screen.runAction('default', menu(1) as Tag);
    await screen.runAction('default', menu(2, { defaultMenu: true }) as Tag);
    expect(api.patch).not.toHaveBeenCalled();
  });
});

describe('lien de ligne du module', () => {
  const linked = defineCollectionScreen<Tag>({
    ...descriptor,
    actions: [
      ...(descriptor.actions ?? []),
      {
        type: 'link',
        id: 'impersonate',
        label: 'user.index.action_impersonate',
        icon: 'login',
        href: (row, urls) => (row.id === 3 ? null : `${urls.impersonate}/${row.id}`),
        eligible: (row) => !row.disabled,
      },
    ],
  });

  it('montre le lien sur les lignes concernées qui ont une adresse', () => {
    const { screen } = screenWith([], { descriptor: linked });
    const ids = (row: Tag) => screen.actionsFor(row).map((action) => action.id);
    expect(ids(tag(1))).toEqual(['edit', 'impersonate', 'disable', 'delete']);
    expect(ids(tag(2, { disabled: true }))).toEqual(['edit', 'enable', 'delete']);
    expect(ids(tag(3))).toEqual(['edit', 'disable', 'delete']);
  });

  it('ouvre l’adresse de la ligne dans l’onglet', async () => {
    const assign = vi.fn();
    vi.stubGlobal('location', { ...window.location, assign });
    const { screen } = screenWith([], { descriptor: linked, urls: { impersonate: '/admin/fr/user/switch' } });
    await screen.runAction('impersonate', tag(1));
    await screen.runAction('impersonate', tag(2, { disabled: true }));
    expect(assign).toHaveBeenCalledExactlyOnceWith('/admin/fr/user/switch/1');
    vi.unstubAllGlobals();
  });

  it('refuse un lien qui reprend l’identifiant d’une action', () => {
    expect(() =>
      defineCollectionScreen<Tag>({
        ...descriptor,
        actions: [{ type: 'link', id: 'delete', label: 'x', icon: 'login', href: () => '/' }],
      })
    ).toThrow('Action de ligne en double');
  });
});

describe('état de la liste dans l’adresse', () => {
  const params = ['moderation', 'pageId'];
  const emptyApi = {
    getCollection: vi.fn().mockResolvedValue({ members: [], total: 0, page: 1, lastPage: 1 }),
  } as unknown as ApiClient;

  it('lit les filtres non vides de l’adresse', () => {
    expect(filtersFromQuery({ moderation: 'moderate', pageId: '', page: '2' }, params)).toEqual({
      moderation: 'moderate',
      pageId: undefined,
    });
  });

  it('lit et écrit filtres, recherche, page, tri et nombre par page, valeurs par défaut omises', () => {
    const query = {
      moderation: 'moderate',
      search: ' été ',
      page: '3',
      'order[createdAt]': 'desc',
      itemsPerPage: '50',
      tab: 'x',
    };
    const state = listStateFromQuery(query, params, 20);
    expect(state).toEqual({
      filters: { moderation: 'moderate', pageId: undefined },
      search: 'été',
      page: 3,
      sort: { key: 'createdAt', direction: 'desc' },
      itemsPerPage: 50,
    });
    expect(listStateToQuery(state, params, 20, query)).toEqual({ ...query, search: 'été' });
    expect(listStateFromQuery({ page: '-1', itemsPerPage: 'abc', 'order[id]': 'up' }, params, 20)).toMatchObject({
      page: 1,
      sort: null,
      itemsPerPage: 20,
    });
    expect(
      listStateToQuery({ filters: {}, search: '', page: 1, sort: null, itemsPerPage: 20 }, params, 20, query)
    ).toEqual({ tab: 'x' });
  });

  it('écrit l’état dans l’adresse des routes du groupe et le relit quand elle change', async () => {
    const collection = createAdminCollection<Tag>(emptyApi, '/admin/tags', {
      filters: { moderation: 'wait_validation' },
      itemsPerPage: 20,
    });
    const term = ref('');
    const route = reactive({
      name: 'comment_index',
      meta: { screenGroup: 'comment_index' },
      query: { moderation: 'wait_validation' } as Record<string, string>,
    });
    const router = { replace: vi.fn() };
    const stop = bindListQuery(collection as never, term, params, route as never, router, 'comment_index', 20);

    collection.filters.pageId = '12';
    term.value = 'été';
    await nextTick();
    expect(router.replace).toHaveBeenLastCalledWith({
      query: { moderation: 'wait_validation', pageId: '12', search: 'été' },
    });

    // Formulaire ouvert à côté de la liste : son adresse suit encore la liste
    route.name = 'comment_edit';
    route.query = { moderation: 'wait_validation', pageId: '12', search: 'été' };
    await nextTick();
    collection.page.value = 2;
    await nextTick();
    expect(router.replace).toHaveBeenLastCalledWith({
      query: { moderation: 'wait_validation', pageId: '12', search: 'été', page: '2' },
    });

    // Entrée de menu de la liste sans filtres : tout est relu, recherche en base comprise
    route.name = 'comment_index';
    route.query = {};
    await nextTick();
    await nextTick();
    expect(collection.filters).toMatchObject({ moderation: undefined, pageId: undefined });
    expect(term.value).toBe('');
    expect(collection.search.value).toBe('');
    expect(collection.page.value).toBe(1);

    // Retour à une adresse avec recherche et page : la page vient après la remise à 1
    route.query = { search: 'abc', page: '3' };
    await flushPromises();
    expect(collection.search.value).toBe('abc');
    expect(term.value).toBe('abc');
    expect(collection.page.value).toBe(3);

    // Route hors du groupe : l'adresse n'est ni lue ni écrite
    router.replace.mockClear();
    route.name = 'tag_index';
    route.meta = { screenGroup: 'tag_index' };
    collection.filters.moderation = 'moderate';
    await nextTick();
    expect(router.replace).not.toHaveBeenCalled();
    stop();
  });
});

describe('selectAll', () => {
  it('lit toute la collection page par page avec les mêmes filtres, plafonnée', async () => {
    const members = (from: number) => Array.from({ length: 100 }, (_, i) => tag(from + i));
    const getCollection = vi.fn((_path: string, query: Record<string, unknown>) =>
      Promise.resolve({ members: members(((query.page as number) - 1) * 100), total: 1500, page: 1, lastPage: 15 })
    );
    const collection = createAdminCollection<Tag>({ getCollection } as unknown as ApiClient, '/admin/tags', {
      filters: { status: 'enabled' },
      withSql: true,
    });
    expect(await collection.selectAll()).toBe(true);
    expect(collection.selected.value).toHaveLength(SELECT_ALL_LIMIT);
    expect(getCollection).toHaveBeenCalledTimes(10);
    expect(getCollection.mock.lastCall?.[1]).toMatchObject({ page: 10, itemsPerPage: 100, status: 'enabled' });
    expect(getCollection.mock.lastCall?.[1].sql).toBeUndefined();
    expect(collection.known.get(999)).toMatchObject({ id: 999 });
  });
});

describe('runPool', () => {
  it('ne lance pas plus de requêtes à la fois que demandé', async () => {
    let running = 0;
    let max = 0;
    const result = await runPool([1, 2, 3, 4, 5, 6, 7], 3, async (n) => {
      running++;
      max = Math.max(max, running);
      await new Promise((resolve) => setTimeout(resolve, 1));
      running--;
      if (n === 7) throw new Error('refusé');
    });
    expect(max).toBe(3);
    expect(result).toEqual({ done: 6, failed: 1 });
  });
});

describe('envoi de ligne du module', () => {
  const sending = defineCollectionScreen<Tag>({
    ...descriptor,
    actions: [
      ...(descriptor.actions ?? []),
      {
        type: 'post',
        id: 'test',
        label: 'mail.collection.action_test',
        icon: 'send',
        operation: 'admin_mail_test_post',
        path: '/admin/mail_tests',
        body: (_, context) => ({ mail: context.iri, locale: context.locale }),
        success: 'mail.notify.test_sent',
      },
    ],
  });

  it('montre l’envoi avec son opération et poste la ligne', async () => {
    const without = screenWith([], { descriptor: sending });
    expect(without.screen.actionsFor(tag(1)).map((action) => action.id)).not.toContain('test');

    const { screen, api } = screenWith([], {
      descriptor: sending,
      operations: ['admin_tag_patch', 'admin_mail_test_post'],
    });
    expect(screen.actionsFor(tag(1)).map((action) => action.id)).toContain('test');
    await screen.runAction('test', tag(1));
    expect(api.post).toHaveBeenCalledWith('/admin/mail_tests', { mail: '/admin/tags/1', locale: 'fr' });
    expect(api.patch).not.toHaveBeenCalled();
  });
});

describe('consultation de ligne', () => {
  const readOnly = defineCollectionScreen<Tag>({
    resource: '/admin/action_logs',
    read: { operation: 'admin_action_log_get_collection' },
    title: 'log.action.title',
    columns: [{ key: 'id', label: 'log.action.column_id' }],
    actions: [{ type: 'view', route: 'log_action_view', operation: 'admin_action_log_get' }],
    rowLabel: (row) => String(row.id),
    messages: {},
  });

  it('montre la consultation seulement si son opération est permise', () => {
    const allowed = screenWith([], { descriptor: readOnly, operations: ['admin_action_log_get'] }).screen;
    expect(allowed.actionsFor(tag(1)).map((action) => action.id)).toEqual(['view']);
    const refused = screenWith([], { descriptor: readOnly, operations: [] }).screen;
    expect(refused.actionsFor(tag(1))).toEqual([]);
  });

  it('ouvre la route de consultation avec l’adresse de la liste', async () => {
    const { screen, router } = screenWith([], { descriptor: readOnly, operations: ['admin_action_log_get'] });
    await screen.runAction('view', tag(4));
    expect(router.push).toHaveBeenCalledExactlyOnceWith({
      name: 'log_action_view',
      params: { id: '4' },
      query: LIST_QUERY,
    });
  });
});
