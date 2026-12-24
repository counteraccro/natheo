import { beforeEach, describe, expect, it, vi } from 'vitest';
import { ref, shallowRef } from 'vue';
import { createMediaActions } from '@/vue/Composables/Admin/Media/useMediaActions';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { notificationState } from '@/vue/Composables/Global/toast';
import { onResourceChange, type ResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';
import { apiStub, folderOf, mediaOf } from '@tests/vue/Composables/Admin/Media/support';
import type { MediaExplorer } from '@/vue/Composables/Admin/Media/useMediaExplorer';
import type { MediaKey } from '@/vue/Composables/Admin/Media/mediaFormat';
import type { ApiQuery } from '@/vue/Composables/Global/Api/ApiClient';

const t = (key: string, params?: Record<string, unknown>): string =>
  params ? `${key}(${JSON.stringify(params)})` : key;

function setup(medias = [mediaOf(1), mediaOf(2, { usageCount: 3, title: 'Plage' })], folders = [folderOf(5)]) {
  const stub = apiStub(() => ({ members: [] }));
  const selected = ref(new Set<MediaKey>());
  const explorer = {
    selected,
    medias: shallowRef(medias),
    folders: shallowRef(folders),
    folderById: (id: number) => folders.find((folder) => folder.id === id),
    refresh: vi.fn(async () => undefined),
    setSelection: vi.fn((keys: MediaKey[]) => (selected.value = new Set(keys))),
  } as unknown as MediaExplorer;
  const confirm = vi.fn(async () => true);
  const save = vi.fn();
  const actions = createMediaActions({ api: stub.api, t, confirm, explorer, apiPrefix: '/api/v2', save });
  return { actions, explorer, selected, confirm, save, ...stub };
}

const titles = (): string[] => notificationState.items.map((item) => item.title);

describe('createMediaActions', () => {
  beforeEach(() => notificationState.items.splice(0));

  it('déplace chaque élément par sa propre requête, IRI du dossier ou racine', async () => {
    const { actions, mock, explorer } = setup();
    await actions.move(['m:1', 'f:5'], 5);
    expect(mock.patch).toHaveBeenCalledWith('/admin/medias/1', { folder: '/api/v2/admin/media_folders/5' });
    expect(mock.patch).toHaveBeenCalledWith('/admin/media_folders/5', { parent: '/api/v2/admin/media_folders/5' });
    await actions.move(['m:1'], null);
    expect(mock.patch).toHaveBeenLastCalledWith('/admin/medias/1', { folder: null });
    expect(explorer.refresh).toHaveBeenCalled();
  });

  it('garde sélectionnés les refusés et donne le message de l’API', async () => {
    const { actions, mock, explorer } = setup();
    mock.patch
      .mockResolvedValueOnce({ folderPath: [] })
      .mockRejectedValueOnce(new ApiError(403, 'Interdit', '2 éléments appartiennent à d’autres utilisateurs.'));
    await actions.trash(['m:1', 'f:5']);
    expect(explorer.setSelection).toHaveBeenLastCalledWith(['f:5']);
    expect(titles()).toEqual(['media.notify.not_trashed({"count":1})', 'media.notify.trashed({"count":1})']);
    expect(notificationState.items[0].text).toBe('2 éléments appartiennent à d’autres utilisateurs.');
  });

  it('garde la sélection faite pendant la relecture, sans les éléments traités', async () => {
    const { actions, explorer, selected } = setup();
    vi.mocked(explorer.refresh).mockImplementationOnce(async () => {
      selected.value = new Set<MediaKey>(['m:1', 'm:2']);
    });
    await actions.move(['m:1'], 5);
    expect([...selected.value]).toEqual(['m:2']);
  });

  it('demande confirmation avant de jeter un média utilisé', async () => {
    const { actions, confirm, mock } = setup();
    confirm.mockResolvedValueOnce(false);
    await actions.trash(['m:1']);
    expect(confirm).not.toHaveBeenCalled();
    await actions.trash(['m:2']);
    expect(confirm).toHaveBeenCalledWith(expect.objectContaining({ tone: 'danger' }));
    expect(mock.patch).toHaveBeenCalledTimes(1);
  });

  it('signale la suppression d’un média une seule fois, comme supprimé', async () => {
    const { actions, mock } = setup();
    const changes: ResourceChange[] = [];
    const stop = onResourceChange('/admin/medias', (change) => changes.push(change));
    await actions.remove(['m:1', 'f:5']);
    stop();
    expect(mock.delete).toHaveBeenCalledWith('/admin/media_folders/5');
    expect(changes).toHaveLength(1);
    expect(changes[0]).toMatchObject({ ids: [1], deleted: true });
  });

  it('compte les éléments restaurés à la racine', async () => {
    const { actions, mock } = setup([mediaOf(1, { folderPath: [{ id: 5, name: 'Dossier 5' }] })]);
    mock.patch.mockResolvedValueOnce({ folderPath: [] });
    await actions.restore(['m:1']);
    expect(mock.patch).toHaveBeenCalledWith('/admin/medias/1', { trashed: false });
    expect(titles()).toContain('media.notify.restored_root({"count":1})');
  });

  it('vide la corbeille : toutes ses pages, dossiers puis médias', async () => {
    const { actions, mock } = setup();
    mock.getCollection.mockImplementation(async (path: string, query?: ApiQuery) => ({
      members: path === '/admin/media_folders' ? [{ id: 7 }] : [{ id: 8 + Number(query?.page ?? 1) }],
      total: 0,
      page: Number(query?.page ?? 1),
      lastPage: path === '/admin/media_folders' ? 1 : 2,
    }));
    await actions.emptyTrash();
    expect(mock.delete.mock.calls.map(([path]) => path)).toEqual([
      '/admin/media_folders/7',
      '/admin/medias/9',
      '/admin/medias/10',
    ]);
  });

  it('télécharge un média seul tel quel, une sélection en archive', async () => {
    const { actions, mock, save } = setup();
    await actions.download(['m:1']);
    expect(save).toHaveBeenCalledWith('/assets/medias/1.png', 'media-1.png');
    URL.createObjectURL = vi.fn(() => 'blob:zip');
    mock.postFile.mockResolvedValueOnce({ blob: new Blob(['zip']), filename: 'mediatheque-2026-11-28.zip' });
    await actions.download(['m:1', 'f:5']);
    expect(mock.postFile).toHaveBeenCalledWith('/admin/media_archives', {
      medias: ['/api/v2/admin/medias/1'],
      folders: ['/api/v2/admin/media_folders/5'],
    });
    expect(save).toHaveBeenLastCalledWith('blob:zip', 'mediatheque-2026-11-28.zip');
  });
});
