import { describe, expect, it, vi, beforeEach } from 'vitest';
import { reactive } from 'vue';
import { flushPromises } from '@vue/test-utils';
import { createDatabaseScreen } from '@/vue/Composables/Admin/Database/useDatabaseScreen';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import * as toast from '@/vue/Composables/Global/toast';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';

const TABLES = [
  { name: 'page', rowCount: 12, size: 4096 },
  { name: 'user', rowCount: 3, size: 2048 },
];
const BACKUPS = [{ id: 'file_dump_2026', size: 900, createdAt: '2026-12-15T10:00:00+00:00' }];

function screenWith(
  api: Partial<Record<keyof ApiClient, unknown>> = {},
  query: Record<string, string> = {},
  denied: string[] = []
) {
  const route = reactive({ query: { ...query } as Record<string, string | undefined> });
  const deps = {
    api: {
      getCollection: vi.fn((path: string) =>
        Promise.resolve({ members: path.endsWith('tables') ? TABLES : BACKUPS, total: 0, page: 1, lastPage: 1 })
      ),
      get: vi.fn().mockResolvedValue({ name: 'page', columns: [] }),
      post: vi.fn().mockResolvedValue({}),
      delete: vi.fn().mockResolvedValue(undefined),
      ...api,
    } as unknown as ApiClient,
    t: (key: string) => key,
    route,
    router: {
      replace: vi.fn(async (to: { query: Record<string, string | undefined> }) => {
        route.query = to.query;
      }),
      push: vi.fn(),
    },
    confirm: vi.fn().mockResolvedValue(true),
    canOperation: (operation: string) => !denied.includes(operation),
    save: vi.fn(),
  };
  return { screen: createDatabaseScreen(deps as never), deps, route };
}

describe('createDatabaseScreen', () => {
  beforeEach(() => {
    vi.spyOn(toast, 'notify').mockImplementation(() => 0);
  });

  it('lit les tables et les sauvegardes, avec leurs totaux', async () => {
    const { screen } = screenWith();
    await screen.load();
    expect(screen.tables.value).toHaveLength(2);
    expect(screen.backups.value).toHaveLength(1);
    expect(screen.totals.value).toEqual({ rows: 15, size: 6144 });
  });

  it('ne lit pas les sauvegardes quand leur opération est désactivée', async () => {
    const { screen, deps } = screenWith({}, {}, ['admin_database_backup_get_collection', 'admin_database_backup_post']);
    await screen.load();
    expect(deps.api.getCollection).toHaveBeenCalledTimes(1);
    expect(screen.backups.value).toEqual([]);
    expect(screen.rights).toMatchObject({ backups: false, create: false, download: true });
    expect(toast.notify).not.toHaveBeenCalled();
  });

  it("ne lit pas les colonnes quand l'opération est désactivée", async () => {
    const { screen, deps } = screenWith({}, {}, ['admin_database_table_get']);
    await screen.select('page');
    await flushPromises();
    expect(deps.api.get).not.toHaveBeenCalled();
  });

  it('filtre les tables par leur nom', async () => {
    const { screen } = screenWith();
    await screen.load();
    screen.term.value = 'US';
    expect(screen.visibleTables.value.map((table) => table.name)).toEqual(['user']);
  });

  it("lit les colonnes de la table ouverte dans l'adresse", async () => {
    const { screen, deps } = screenWith();
    await screen.select('page');
    await flushPromises();
    expect(deps.api.get).toHaveBeenCalledWith('/admin/database_tables/page');
    expect(screen.detail.value?.name).toBe('page');
  });

  it('met en avant la sauvegarde de la notification', () => {
    const { screen } = screenWith({}, { backup: 'file_dump_2026' });
    expect(screen.highlight.value).toBe('file_dump_2026');
  });

  it('télécharge une sauvegarde sous le nom reçu', async () => {
    const blob = new Blob(['--']);
    const { screen, deps } = screenWith({
      getFile: vi.fn().mockResolvedValue({ blob, filename: 'file_dump_2026.sql' }),
    });
    await screen.download('file_dump_2026');
    expect(deps.api.getFile).toHaveBeenCalledWith('/admin/database_backups/file_dump_2026/content');
    expect(deps.save).toHaveBeenCalledWith(blob, 'file_dump_2026.sql');
  });

  it('supprime une sauvegarde après confirmation et retire sa mise en avant', async () => {
    const { screen, deps, route } = screenWith({}, { backup: 'file_dump_2026' });
    expect(await screen.remove('file_dump_2026')).toBe(true);
    expect(deps.api.delete).toHaveBeenCalledWith('/admin/database_backups/file_dump_2026');
    expect(route.query.backup).toBeUndefined();
  });

  it('ne supprime rien sans confirmation', async () => {
    const { screen, deps } = screenWith();
    deps.confirm.mockResolvedValue(false);
    expect(await screen.remove('file_dump_2026')).toBe(false);
    expect(deps.api.delete).not.toHaveBeenCalled();
  });

  it('lance une sauvegarde, nom vide envoyé à null', async () => {
    const { screen, deps } = screenWith();
    expect(await screen.create({ tables: [], content: 'all', name: '  ' })).toEqual([]);
    expect(deps.api.post).toHaveBeenCalledWith('/admin/database_backups', { tables: [], content: 'all', name: null });
  });

  it('renvoie les violations d’une sauvegarde refusée', async () => {
    const error = new ApiError(422, 'Invalide', null, { violations: [{ propertyPath: 'name', message: 'Déjà pris' }] });
    const { screen } = screenWith({ post: vi.fn().mockRejectedValue(error) });
    const violations = await screen.create({ tables: ['page'], content: 'data', name: 'dump' });
    expect(violations?.[0]).toMatchObject({ propertyPath: 'name', message: 'Déjà pris' });
  });
});
