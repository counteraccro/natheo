import { describe, expect, it, vi } from 'vitest';
import { effectScope } from 'vue';
import { flushPromises } from '@vue/test-utils';
import { createLogViewer, LOG_ENTRIES_PER_PAGE } from '@/vue/Composables/Admin/Log/useLogViewer';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import * as toast from '@/vue/Composables/Global/toast';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';

const FILE = { id: 'ZGV2LmxvZw', path: 'cms/dev/app.log', channel: 'app', environment: 'dev', date: null };

function viewerWith(api: Partial<Record<keyof ApiClient, unknown>>, confirmed = true) {
  const deps = {
    api: {
      get: vi.fn().mockResolvedValue(FILE),
      getCollection: vi.fn().mockResolvedValue({ members: [], total: 0, page: 1, lastPage: 1 }),
      ...api,
    } as unknown as ApiClient,
    t: (key: string) => key,
    confirm: vi.fn().mockResolvedValue(confirmed),
    save: vi.fn(),
  };
  return { viewer: createLogViewer(FILE.id, deps), deps };
}

describe('createLogViewer', () => {
  it('lit le fichier puis ses lignes, filtrées par niveau', async () => {
    const { viewer, deps } = viewerWith({});
    await viewer.load();
    expect(deps.api.get).toHaveBeenCalledWith('/admin/log_files/ZGV2LmxvZw');
    expect(viewer.file.value?.path).toBe('cms/dev/app.log');
    expect(deps.api.getCollection).toHaveBeenLastCalledWith('/admin/log_files/ZGV2LmxvZw/entries', {
      page: 1,
      itemsPerPage: LOG_ENTRIES_PER_PAGE,
      search: '',
    });

    viewer.level.value = 'error';
    await flushPromises();
    expect(vi.mocked(deps.api.getCollection).mock.lastCall?.[1]).toMatchObject({ level: 'error' });
  });

  it('cherche le texte saisi après un court délai', async () => {
    vi.useFakeTimers();
    const { viewer, deps } = viewerWith({});
    await viewer.load();
    viewer.term.value = 'Doctrine';
    await flushPromises();
    expect(vi.mocked(deps.api.getCollection).mock.lastCall?.[1]).toMatchObject({ search: '' });
    vi.advanceTimersByTime(300);
    await flushPromises();
    expect(vi.mocked(deps.api.getCollection).mock.lastCall?.[1]).toMatchObject({ search: 'Doctrine' });
    vi.useRealTimers();
  });

  it('abandonne la recherche en attente quand la lecture est fermée', async () => {
    vi.useFakeTimers();
    const scope = effectScope();
    const { viewer } = scope.run(() => viewerWith({}))!;
    await viewer.load();
    viewer.term.value = 'Doctrine';
    await flushPromises();
    scope.stop();
    vi.advanceTimersByTime(300);
    expect(viewer.entries.search.value).toBe('');
    vi.useRealTimers();
  });

  it('signale un fichier qui n’existe plus', async () => {
    const error = new ApiError(404, 'Introuvable', null);
    const { viewer } = viewerWith({ get: vi.fn().mockRejectedValue(error) });
    await viewer.load();
    expect(viewer.missing.value).toBe(true);
    expect(viewer.file.value).toBeNull();
  });

  it('télécharge le contenu sous le nom reçu', async () => {
    const blob = new Blob(['{}']);
    const getFile = vi.fn().mockResolvedValue({ blob, filename: 'app.log' });
    const { viewer, deps } = viewerWith({ getFile });
    await viewer.load();
    await viewer.download();
    expect(getFile).toHaveBeenCalledWith('/admin/log_files/ZGV2LmxvZw/content');
    expect(deps.save).toHaveBeenCalledWith(blob, 'app.log');
  });

  it('supprime le fichier après confirmation seulement', async () => {
    const notify = vi.spyOn(toast, 'notify').mockImplementation(() => 0);
    const remove = vi.fn().mockResolvedValue(undefined);
    const refused = viewerWith({ delete: remove }, false).viewer;
    await refused.load();
    expect(await refused.remove()).toBe(false);
    expect(remove).not.toHaveBeenCalled();

    const { viewer } = viewerWith({ delete: remove });
    await viewer.load();
    expect(await viewer.remove()).toBe(true);
    expect(remove).toHaveBeenCalledWith('/admin/log_files/ZGV2LmxvZw');
    expect(notify).toHaveBeenCalledWith('success', 'log.notify.deleted');
    notify.mockRestore();
  });
});
