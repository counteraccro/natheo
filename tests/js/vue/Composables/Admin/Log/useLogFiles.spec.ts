import { describe, expect, it, vi } from 'vitest';
import { createLogFiles } from '@/vue/Composables/Admin/Log/useLogFiles';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminLogFile } from '@/ts/Admin/Api/AdminLog.type';

function fileOf(path: string, values: Partial<AdminLogFile> = {}): AdminLogFile {
  return { id: path, path, channel: 'app', environment: 'dev', date: null, size: 1, updatedAt: '', ...values };
}

const FILES = [
  fileOf('dev-2026-12-14.log', { date: '2026-12-14' }),
  fileOf('cms/dev/auth-2026-12-14.log', { channel: 'auth', date: '2026-12-14' }),
  fileOf('cms/test/doctrine-2026-12-13.log', { channel: 'doctrine', environment: 'test', date: '2026-12-13' }),
  fileOf('prod.log', { environment: 'prod' }),
];

async function loaded() {
  const getCollection = vi.fn().mockResolvedValue({ members: FILES, total: 4, page: 1, lastPage: 1 });
  const state = createLogFiles({ getCollection } as unknown as ApiClient, () => new Date(2026, 11, 14, 10));
  await state.load();
  expect(getCollection).toHaveBeenCalledWith('/admin/log_files');
  return state;
}

describe('createLogFiles', () => {
  it('donne les jours d’aujourd’hui et d’hier', () => {
    const state = createLogFiles({} as ApiClient, () => new Date(2026, 0, 1, 10));
    expect([state.today, state.yesterday]).toEqual(['2026-01-01', '2025-12-31']);
  });

  it('compte les fichiers par environnement', async () => {
    const state = await loaded();
    expect(state.environments.value).toEqual(['dev', 'prod', 'test']);
    expect(state.countOf('')).toBe(4);
    expect(state.countOf('dev')).toBe(2);
  });

  it('groupe les fichiers par jour dans l’ordre de l’API', async () => {
    const state = await loaded();
    expect(state.groups.value.map((group) => [group.date, group.files.length])).toEqual([
      ['2026-12-14', 2],
      ['2026-12-13', 1],
      [null, 1],
    ]);
  });

  it('filtre par environnement, canal et période', async () => {
    const state = await loaded();
    state.filters.channel = 'auth';
    expect(state.visible.value.map((file) => file.path)).toEqual(['cms/dev/auth-2026-12-14.log']);

    state.filters.channel = '';
    state.filters.period = 'yesterday';
    expect(state.visible.value.map((file) => file.path)).toEqual(['cms/test/doctrine-2026-12-13.log']);

    state.filters.period = 'today';
    state.filters.environment = 'dev';
    expect(state.visible.value).toHaveLength(2);

    state.filters.period = 'date';
    expect(state.visible.value).toHaveLength(2);
    state.filters.date = '2026-12-13';
    expect(state.visible.value).toEqual([]);
  });
});
