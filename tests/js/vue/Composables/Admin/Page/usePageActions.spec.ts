import { describe, expect, it, vi } from 'vitest';
import { computed, defineComponent, h, ref } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useConfirm } from '@/vue/Composables/Admin/useConfirm';
import { usePageActions, type PageActions } from '@/vue/Composables/Admin/Page/usePageActions';
import type { PageEditor, PageEditorContext } from '@/vue/Composables/Admin/Page/usePageEditor';
import type { AdminPageItem } from '@/ts/Admin/Api/AdminPage.type';
import { bootstrap } from '@tests/vue/Composables/Admin/support';

/** Page lue par l'API : brouillon jamais publié, modifiable, publiable par l'utilisateur */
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
    translations: [],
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
    can: { publish: true, submit: false, validate: false },
    links: [{ locale: 'fr', url: 'https://site.test/fr/page/accueil', preview: '/preview/4' }],
    ...overrides,
  } as AdminPageItem;
}

interface Setup {
  page?: AdminPageItem | null;
  readOnly?: boolean;
}

async function setup({ page = pageItem(), readOnly = false }: Setup = {}) {
  const editor = {
    id: ref(page?.id ?? null),
    page: ref(page),
    busy: ref(false),
    readOnly: computed(() => readOnly),
    dirty: computed(() => false),
    publishable: computed(() => true),
    autosave: ref('idle'),
    autosavedAt: ref(null),
    publish: vi.fn().mockResolvedValue(true),
    decide: vi.fn().mockResolvedValue(true),
    discardDraft: vi.fn().mockResolvedValue(true),
    patchState: vi.fn().mockResolvedValue(true),
    remove: vi.fn().mockResolvedValue(true),
  } as unknown as PageEditor;
  const context: PageEditorContext = {
    editor,
    locale: ref('fr'),
    localeIndex: computed(() => 0),
    tab: ref('info'),
    slot: ref(1),
  };
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/pages', name: 'page_index', component: { render: () => null } },
      { path: '/pages/:id', name: 'page_edit', component: { render: () => null } },
    ],
  });
  await router.push('/pages/4');
  let actions!: PageActions;
  mount(
    defineComponent({
      setup() {
        actions = usePageActions(context);
        return () => h('div');
      },
    }),
    { global: { plugins: [router], provide: { [ADMIN_CONTEXT as symbol]: createAdminContext(bootstrap()) } } }
  );
  return { actions, editor, router };
}

const ids = (list: { id: string }[]): string[] => list.map((action) => action.id);

describe('usePageActions', () => {
  it('création : seul le bouton d’envoi Créer', async () => {
    const { actions } = await setup({ page: null });
    expect(actions.main.value).toEqual([expect.objectContaining({ id: 'create', submit: true, variant: 'primary' })]);
    expect(actions.secondary.value).toEqual([]);
    expect(actions.preview.value).toBeNull();
    expect(actions.remove.value).toBeNull();
    expect(actions.showsAutosave.value).toBe(true);
  });

  it('brouillon jamais publié : enregistrer et publier, puis désactiver, archiver, supprimer', async () => {
    const { actions } = await setup();
    expect(ids(actions.main.value)).toEqual(['save', 'publish']);
    expect(actions.main.value[0].label).toBe('page.actions.save');
    expect(actions.preview.value?.href).toBe('/preview/4');
    expect(ids(actions.secondary.value)).toEqual(['toggle', 'archive']);
    expect(actions.remove.value?.danger).toBe(true);
  });

  it('page en ligne avec brouillon : voir en ligne et abandonner le brouillon', async () => {
    const { actions } = await setup({ page: pageItem({ status: 'publish', hasDraft: true }) });
    expect(actions.main.value.map((action) => action.label)).toEqual([
      'page.actions.save_draft',
      'page.actions.publish_draft',
    ]);
    expect(ids(actions.secondary.value)).toEqual(['view_online', 'discard', 'toggle', 'archive']);
    expect(actions.secondary.value[0].href).toBe('https://site.test/fr/page/accueil');
  });

  it('sans droit de publier : soumettre à la place de publier', async () => {
    const { actions } = await setup({ page: pageItem({ can: { publish: false, submit: true, validate: false } }) });
    expect(ids(actions.main.value)).toEqual(['save', 'submit']);
  });

  it('en attente : valider et refuser pour un valideur, retirer pour l’auteur', async () => {
    const pending = { validationStatus: 'pending' } as Partial<AdminPageItem>;
    const validator = await setup({
      page: pageItem({ ...pending, can: { publish: true, submit: false, validate: true } }),
    });
    expect(ids(validator.actions.main.value)).toEqual(['refuse', 'approve']);
    validator.actions.main.value[0].run!();
    expect(validator.actions.refusing.value).toBe(true);

    const author = await setup({ page: pageItem(pending) });
    expect(ids(author.actions.main.value)).toEqual(['withdraw']);
    const reader = await setup({
      page: pageItem({ ...pending, permissions: { edit: false, disable: false, delete: false } }),
    });
    expect(reader.actions.main.value).toEqual([]);
  });

  it('landing page, archivée ou en lecture seule : actions retirées', async () => {
    const landing = await setup({ page: pageItem({ landingPage: true }) });
    expect(ids(landing.actions.secondary.value)).toEqual([]);
    expect(landing.actions.remove.value).toBeNull();

    const archived = await setup({ page: pageItem({ status: 'archived' }) });
    expect(archived.actions.preview.value).toBeNull();
    expect(ids(archived.actions.secondary.value)).toEqual([]);

    const readOnly = await setup({ readOnly: true });
    expect(readOnly.actions.main.value).toEqual([]);
    expect(ids(readOnly.actions.secondary.value)).toEqual(['toggle']);
    expect(readOnly.actions.showsAutosave.value).toBe(false);
  });

  it('supprime après confirmation et revient à la liste', async () => {
    const { actions, editor, router } = await setup();
    const { answer } = useConfirm();
    actions.remove.value!.run!();
    await flushPromises();
    answer(true);
    await flushPromises();
    expect(editor.remove).toHaveBeenCalled();
    expect(router.currentRoute.value.name).toBe('page_index');
  });

  it('refuse avec le motif et ferme le dialogue', async () => {
    const { actions, editor } = await setup({ page: pageItem({ validationStatus: 'pending' }) });
    actions.refusing.value = true;
    await actions.refuse('Trop court');
    expect(editor.decide).toHaveBeenCalledWith('refuse', 'Trop court');
    expect(actions.refusing.value).toBe(false);
  });
});
