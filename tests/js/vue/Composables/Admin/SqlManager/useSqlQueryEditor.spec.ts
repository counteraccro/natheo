import { describe, expect, it, vi, beforeEach } from 'vitest';
import { ref, shallowRef } from 'vue';
import { createSqlQueryEditor } from '@/vue/Composables/Admin/SqlManager/useSqlQueryEditor';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import * as toast from '@/vue/Composables/Global/toast';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminResource } from '@/vue/Composables/Admin/useAdminResource';
import type { AdminSqlQuery } from '@/ts/Admin/Api/AdminSqlQuery.type';

const QUERY: AdminSqlQuery = {
  id: 4,
  name: 'Pages publiées',
  query: 'SELECT id FROM page',
  disabled: false,
  author: null,
  createdAt: null,
  updatedAt: null,
  permissions: { edit: true, disable: true, delete: true },
};

function resourceOf(id: number | null, data: AdminSqlQuery = { ...QUERY }) {
  return {
    data: ref<AdminSqlQuery | null>(data),
    id: ref(id),
    etag: ref<string | null>('"v1"'),
    loading: ref(false),
    saving: ref(false),
    conflict: ref(false),
    error: shallowRef<ApiError | null>(null),
    errors: {},
    load: vi.fn().mockResolvedValue(undefined),
    save: vi.fn().mockResolvedValue({ ...data, id: 9 }),
    remove: vi.fn().mockResolvedValue(true),
    dispose: vi.fn(),
  } as unknown as AdminResource<AdminSqlQuery>;
}

function editorWith(resource: AdminResource<AdminSqlQuery>, api: Partial<Record<keyof ApiClient, unknown>> = {}) {
  const deps = {
    api: {
      get: vi.fn().mockResolvedValue({ platform: 'postgresql', tables: [{ name: 'page', columns: [] }] }),
      post: vi.fn(),
      ...api,
    } as unknown as ApiClient,
    t: (key: string) => key,
    router: { push: vi.fn(), replace: vi.fn() },
    confirm: vi.fn().mockResolvedValue(true),
    canOperation: vi.fn().mockReturnValue(true),
  };
  return { editor: createSqlQueryEditor(resource, deps), deps };
}

describe('createSqlQueryEditor', () => {
  beforeEach(() => {
    vi.spyOn(toast, 'notify').mockImplementation(() => 0);
  });

  it('lit la requête et le schéma de la base', async () => {
    const resource = resourceOf(4);
    const { editor, deps } = editorWith(resource);
    await editor.load();
    expect(resource.load).toHaveBeenCalled();
    expect(deps.api.get).toHaveBeenCalledWith('/admin/sql_query_schema');
    expect(editor.schema.value?.platform).toBe('postgresql');
  });

  it('garde un schéma vide quand sa lecture échoue', async () => {
    const { editor } = editorWith(resourceOf(null), { get: vi.fn().mockRejectedValue(new Error('réseau')) });
    await editor.load();
    expect(editor.schema.value?.tables).toEqual([]);
  });

  it('signale une requête supprimée', async () => {
    const resource = resourceOf(4);
    resource.error.value = new ApiError(404, 'Introuvable', null);
    const { editor } = editorWith(resource);
    await editor.load();
    expect(editor.missing.value).toBe(true);
  });

  it('exécute la requête saisie et garde le résultat', async () => {
    const result = { columns: ['id'], rows: [['1']], rowCount: 1, truncated: false, duration: 3 };
    const { editor, deps } = editorWith(resourceOf(null), { post: vi.fn().mockResolvedValue(result) });
    await editor.run();
    expect(deps.api.post).toHaveBeenCalledWith('/admin/sql_query_executions', { query: 'SELECT id FROM page' });
    expect(editor.result.value).toEqual(result);
    expect(editor.running.value).toBe(false);
  });

  it("n'exécute pas une requête vide", async () => {
    const { editor, deps } = editorWith(resourceOf(null, { ...QUERY, query: '  ' }));
    await editor.run();
    expect(deps.api.post).not.toHaveBeenCalled();
  });

  it('montre le refus de la base sous la requête', async () => {
    const error = new ApiError(422, 'Invalide', null, {
      violations: [{ propertyPath: 'query', message: "Table 'nope' inconnue" }],
    });
    const { editor } = editorWith(resourceOf(null), { post: vi.fn().mockRejectedValue(error) });
    await editor.run();
    expect(editor.runError.value).toBe("Table 'nope' inconnue");
    expect(editor.result.value).toBeNull();
    expect(toast.notify).not.toHaveBeenCalled();
  });

  it('ouvre la requête créée à son adresse', async () => {
    const resource = resourceOf(null);
    const { editor, deps } = editorWith(resource);
    await editor.save();
    expect(resource.save).toHaveBeenCalledWith({ name: 'Pages publiées', query: 'SELECT id FROM page' });
    expect(deps.router.replace).toHaveBeenCalledWith({ name: 'sql_manager_edit', params: { id: '9' } });
  });

  it('reste sur la requête enregistrée après sa modification', async () => {
    const { editor, deps } = editorWith(resourceOf(4));
    await editor.save();
    expect(deps.router.replace).not.toHaveBeenCalled();
    expect(toast.notify).toHaveBeenCalledWith('success', 'sql_manager.notify.saved');
  });

  it('désactive après confirmation, avec la version lue', async () => {
    const patchResource = vi.fn().mockResolvedValue({ data: { ...QUERY, disabled: true }, etag: '"v2"' });
    const resource = resourceOf(4);
    const { editor, deps } = editorWith(resource, { patchResource });
    await editor.toggle();
    expect(deps.confirm).toHaveBeenCalled();
    expect(patchResource).toHaveBeenCalledWith('/admin/sql_queries/4', { disabled: true }, { ifMatch: '"v1"' });
    expect(resource.etag.value).toBe('"v2"');
  });

  it('signale un conflit de version au changement de statut', async () => {
    const patchResource = vi.fn().mockRejectedValue(new ApiError(412, 'Modifiée ailleurs', null));
    const resource = resourceOf(4);
    const { editor } = editorWith(resource, { patchResource });
    await editor.toggle();
    expect(resource.conflict.value).toBe(true);
  });

  it('revient à la liste après la suppression', async () => {
    const resource = resourceOf(4);
    const { editor, deps } = editorWith(resource);
    await editor.remove();
    expect(resource.remove).toHaveBeenCalled();
    expect(deps.router.push).toHaveBeenCalledWith({ name: 'sql_manager_index' });
  });

  it('suit les droits du compte et de la requête', () => {
    const resource = resourceOf(4, { ...QUERY, permissions: { edit: true, disable: false, delete: false } });
    const { editor } = editorWith(resource);
    expect(editor.canSave.value).toBe(true);
    expect(editor.canToggle.value).toBe(false);
    expect(editor.canDelete.value).toBe(false);
    expect(editorWith(resourceOf(null)).editor.canDelete.value).toBe(false);
  });
});
