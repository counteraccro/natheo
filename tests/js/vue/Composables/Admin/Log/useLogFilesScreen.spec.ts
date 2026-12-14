import { describe, expect, it, vi } from 'vitest';
import { reactive } from 'vue';
import { createLogFiles } from '@/vue/Composables/Admin/Log/useLogFiles';
import { createLogFilesScreen } from '@/vue/Composables/Admin/Log/useLogFilesScreen';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminLogFile } from '@/ts/Admin/Api/AdminLog.type';

function fileOf(id: string): AdminLogFile {
  return { id, path: id + '.log', channel: 'app', environment: 'dev', date: null, size: 1, updatedAt: '' };
}

async function screenWith(ids: string[], query: Record<string, string> = {}) {
  const getCollection = vi
    .fn()
    .mockResolvedValue({ members: ids.map(fileOf), total: ids.length, page: 1, lastPage: 1 });
  const state = createLogFiles({ getCollection } as unknown as ApiClient);
  await state.load();
  const route = reactive({ query: { tab: 'files', ...query } });
  const router = { replace: vi.fn() };
  return { screen: createLogFilesScreen(state, route, router), route, router, getCollection };
}

describe('createLogFilesScreen', () => {
  it('ouvre le fichier de l’adresse, le premier listé sinon, aucun sans fichier', async () => {
    expect((await screenWith(['a', 'b'], { file: 'b' })).screen.current.value).toBe('b');
    expect((await screenWith(['a', 'b'])).screen.current.value).toBe('a');
    expect((await screenWith(['a', 'b'], { file: '' })).screen.current.value).toBe('a');
    expect((await screenWith([])).screen.current.value).toBeNull();
  });

  it('relit la liste puis ouvre le fichier suivant après une suppression', async () => {
    const { screen, router, getCollection } = await screenWith(['a', 'b', 'c'], { file: 'b' });
    await screen.deleted('b');
    expect(getCollection).toHaveBeenCalledTimes(2);
    expect(router.replace).toHaveBeenCalledWith({ query: { tab: 'files', file: 'c' } });
  });

  it('ouvre le précédent après le dernier fichier, aucun après le seul fichier', async () => {
    const last = await screenWith(['a', 'b'], { file: 'b' });
    await last.screen.deleted('b');
    expect(last.router.replace).toHaveBeenCalledWith({ query: { tab: 'files', file: 'a' } });

    const only = await screenWith(['a'], { file: 'a' });
    await only.screen.deleted('a');
    expect(only.router.replace).toHaveBeenCalledWith({ query: { tab: 'files', file: undefined } });
  });
});
