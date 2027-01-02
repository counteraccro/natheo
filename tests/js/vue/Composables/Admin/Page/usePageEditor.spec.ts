import { afterEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import { createPageEditor, PAGE_LEAVE_KEY } from '@/vue/Composables/Admin/Page/usePageEditor';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { leaveGuard } from '@/vue/Composables/Admin/leaveGuard';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminPageItem } from '@/ts/Admin/Api/AdminPage.type';

const LOCALES = ['fr', 'en'];

/** Page lue par l'API, statut et brouillon donnés */
function pageItem(overrides: Partial<AdminPageItem> = {}): AdminPageItem {
  return {
    id: 4,
    title: 'Accueil',
    status: 'draft',
    disabled: false,
    validationStatus: 'none',
    validation: null,
    landingPage: false,
    hasDraft: false,
    category: 'page',
    render: 'one_block',
    headerImage: null,
    comments: { open: true, rule: 'wait_validation' },
    translations: [
      { locale: 'fr', title: 'Accueil', slug: 'accueil', metas: null },
      { locale: 'en', title: 'Home', slug: 'home', metas: null },
    ],
    blocks: [],
    tags: [],
    menus: [],
    author: { id: 1, login: 'admin' },
    readCount: 0,
    commentCount: 0,
    createdAt: '2026-12-01T10:00:00+00:00',
    updatedAt: '2026-12-01T10:00:00+00:00',
    permissions: { edit: true, disable: true, delete: true },
    menuLock: null,
    can: { publish: true, submit: false, validate: true },
    links: [],
    ...overrides,
  };
}

function editorWith(api: Partial<Record<keyof ApiClient, unknown>>, options: { keepMenus?: boolean } = {}) {
  const client = {
    getCollection: vi.fn().mockResolvedValue({ members: [], total: 0, page: 1, lastPage: 1 }),
    ...api,
  } as unknown as ApiClient;
  return createPageEditor({
    api: client,
    t: (key) => key,
    apiPrefix: '/api/v2',
    locales: LOCALES,
    openComment: true,
    commentWaitValidation: true,
    autosaveDelay: 10,
    ...options,
  });
}

afterEach(() => {
  leaveGuard.untrack(PAGE_LEAVE_KEY);
  vi.useRealTimers();
});

describe('createPageEditor', () => {
  it('part d’une page vide et la crée par POST', async () => {
    const postResource = vi.fn().mockResolvedValue({ data: pageItem(), etag: '"v1"' });
    const editor = editorWith({ postResource });
    await editor.load(null);
    expect(editor.form.value?.translations.map((item) => item.locale)).toEqual(LOCALES);
    editor.form.value!.translations[0].title = 'Accueil';
    expect(await editor.save()).toBe(true);
    expect(postResource).toHaveBeenCalledWith('/admin/pages', expect.objectContaining({ category: 'page' }));
    expect(editor.id.value).toBe(4);
    expect(editor.dirty.value).toBe(false);
  });

  it('donne la dernière sauvegarde automatique, oubliée une fois la page enregistrée', async () => {
    vi.useFakeTimers();
    const editor = editorWith({
      getResource: vi.fn().mockResolvedValue({ data: pageItem(), etag: '"v1"' }),
      post: vi.fn().mockResolvedValue({ id: 12, createdAt: '2026-12-02T10:00:00+00:00' }),
      patchResource: vi.fn().mockResolvedValue({ data: pageItem({ title: 'Suite' }), etag: '"v2"' }),
    });
    await editor.load(4);
    expect(editor.autosavedRevision.value).toBeNull();
    editor.form.value!.translations[0].title = 'Suite';
    await nextTick();
    await vi.advanceTimersByTimeAsync(20);
    expect(editor.autosavedRevision.value).toBe(12);
    await editor.save();
    expect(editor.autosavedRevision.value).toBeNull();
  });

  it('ignore la réponse d’une sauvegarde automatique envoyée avant un enregistrement', async () => {
    vi.useFakeTimers();
    let answer: (revision: unknown) => void = () => undefined;
    const editor = editorWith({
      getResource: vi.fn().mockResolvedValue({ data: pageItem(), etag: '"v1"' }),
      post: vi.fn(() => new Promise((resolve) => (answer = resolve))),
      patchResource: vi.fn().mockResolvedValue({ data: pageItem(), etag: '"v2"' }),
    });
    await editor.load(4);
    editor.form.value!.translations[0].title = 'A';
    await nextTick();
    await vi.advanceTimersByTimeAsync(20);
    await editor.save();
    answer({ id: 12, createdAt: '2026-12-02T10:00:00+00:00' });
    await nextTick();
    await nextTick();
    expect(editor.autosavedRevision.value).toBeNull();
    expect(editor.autosave.value).toBe('idle');
  });

  it('restaure une sauvegarde, avec ses menus ou ceux de la page', async () => {
    const menu = (id: number) => ({ id, name: `Menu ${id}`, position: 'header' });
    const api = {
      getResource: vi.fn().mockResolvedValue({ data: pageItem({ menus: [menu(1)] }), etag: '"v1"' }),
      get: vi.fn().mockResolvedValue({ ...pageItem({ menus: [menu(2)] }), id: 12 }),
    };
    for (const [keepMenus, expected] of [
      [false, 2],
      [true, 1],
    ] as const) {
      const editor = editorWith(api, { keepMenus });
      await editor.load(4);
      expect(await editor.restore(12)).toBe(true);
      expect(editor.form.value?.menus.map((item) => item.id)).toEqual([expected]);
      expect(editor.autosavedRevision.value).toBe(12);
    }
  });

  it('modifie une page jamais publiée par PATCH avec son ETag', async () => {
    const patchResource = vi.fn().mockResolvedValue({ data: pageItem({ title: 'Nouveau' }), etag: '"v2"' });
    const editor = editorWith({
      getResource: vi.fn().mockResolvedValue({ data: pageItem(), etag: '"v1"' }),
      patchResource,
    });
    await editor.load(4);
    editor.form.value!.translations[0].title = 'Nouveau';
    expect(editor.dirty.value).toBe(true);
    await editor.save();
    expect(patchResource).toHaveBeenCalledWith('/admin/pages/4', expect.any(Object), { ifMatch: '"v1"' });
  });

  it('lit et enregistre le brouillon d’une page publiée', async () => {
    const live = pageItem({ status: 'publish', hasDraft: true });
    const getResource = vi
      .fn()
      .mockImplementation((path: string) =>
        Promise.resolve(
          path.startsWith('/admin/page_drafts')
            ? { data: { ...live, title: 'Brouillon' }, etag: '"d1"' }
            : { data: live, etag: '"p1"' }
        )
      );
    const putResource = vi.fn().mockResolvedValue({ data: { ...live, title: 'Brouillon 2' }, etag: '"d2"' });
    const editor = editorWith({ getResource, putResource });
    await editor.load(4);
    expect(editor.usesDraft.value).toBe(true);
    expect(editor.draft.value?.title).toBe('Brouillon');
    editor.form.value!.category = 'blog';
    await editor.save();
    expect(putResource).toHaveBeenCalledWith('/admin/page_drafts/4', expect.any(Object), { ifMatch: '"d1"' });
  });

  it('enregistre les modifications avant de publier', async () => {
    const calls: string[] = [];
    const editor = editorWith({
      getResource: vi.fn().mockResolvedValue({ data: pageItem(), etag: '"v1"' }),
      patchResource: vi.fn().mockImplementation(() => {
        calls.push('patch');
        return Promise.resolve({ data: pageItem(), etag: '"v2"' });
      }),
      post: vi.fn().mockImplementation((path: string) => {
        calls.push(path);
        return Promise.resolve({});
      }),
    });
    await editor.load(4);
    editor.form.value!.category = 'blog';
    expect(await editor.publish()).toBe(true);
    expect(calls).toEqual(['patch', '/admin/page_publications']);
  });

  it('met la page en lecture seule pour un contributeur pendant la validation', async () => {
    const editor = editorWith({
      getResource: vi.fn().mockResolvedValue({
        data: pageItem({ validationStatus: 'pending', can: { publish: false, submit: false, validate: false } }),
        etag: '"v1"',
      }),
    });
    await editor.load(4);
    expect(editor.readOnly.value).toBe(true);
  });

  it('range les erreurs 422 par champ et signale le conflit 412', async () => {
    const patchResource = vi
      .fn()
      .mockRejectedValueOnce(
        new ApiError(422, 'Invalide', null, {
          violations: [{ propertyPath: 'translations[1].slug', message: 'Déjà prise' }],
        })
      )
      .mockRejectedValueOnce(new ApiError(412, 'Conflit'));
    const editor = editorWith({
      getResource: vi.fn().mockResolvedValue({ data: pageItem(), etag: '"v1"' }),
      patchResource,
    });
    await editor.load(4);
    editor.form.value!.category = 'blog';
    expect(await editor.save()).toBe(false);
    expect(editor.errors.messagesFor('translations[1].slug')).toEqual(['Déjà prise']);
    expect(await editor.save()).toBe(false);
    expect(editor.conflict.value).toBe(true);
  });

  it('sauvegarde une révision après la dernière modification', async () => {
    vi.useFakeTimers();
    const post = vi.fn().mockResolvedValue({ id: 1, createdAt: '2026-12-05T10:00:00+00:00' });
    const editor = editorWith({ getResource: vi.fn().mockResolvedValue({ data: pageItem(), etag: '"v1"' }), post });
    await editor.load(4);
    editor.form.value!.category = 'blog';
    await nextTick();
    expect(editor.autosave.value).toBe('pending');
    await vi.advanceTimersByTimeAsync(20);
    expect(post).toHaveBeenCalledWith('/admin/page_revisions', {
      page: '/api/v2/admin/pages/4',
      content: expect.objectContaining({ category: 'blog' }),
    });
    expect(editor.autosave.value).toBe('saved');
  });
});
