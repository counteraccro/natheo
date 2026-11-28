import { describe, expect, it, vi } from 'vitest';
import { nextTick, ref } from 'vue';
import type { LocationQuery, LocationQueryRaw } from 'vue-router';
import { createMediaExplorer, placeFromQuery, placeToQuery } from '@/vue/Composables/Admin/Media/useMediaExplorer';
import { apiStub, folderOf, mediaOf } from '@tests/vue/Composables/Admin/Media/support';
import type { ApiQuery } from '@/vue/Composables/Global/Api/ApiClient';

const photos = folderOf(1, { name: 'Photos', mediaCount: 4 });
const summer = folderOf(2, { name: 'Été', folderPath: [{ id: 1, name: 'Photos' }], mediaCount: 2 });
const logos = folderOf(3, { name: 'Logos', mediaCount: 1 });

function setup(answer?: (path: string, query: ApiQuery) => { members: unknown[]; total?: number; lastPage?: number }) {
  const query = ref<LocationQuery>({});
  const stub = apiStub(
    answer ??
      ((path, params) => {
        if (params.tree) return { members: [photos, summer, logos] };
        if (params.itemsPerPage === 1) return { members: [], total: params.trash ? 2 : 5 };
        if (path === '/admin/media_folders') return { members: params.trash ? [] : [photos, logos] };
        return { members: [mediaOf(10), mediaOf(11)], total: 30, lastPage: 2 };
      })
  );
  const navigate = vi.fn((next: LocationQueryRaw) => {
    query.value = next as LocationQuery;
  });
  const confirmLeave = vi.fn(async () => true);
  const explorer = createMediaExplorer({ api: stub.api, query: () => query.value, navigate, confirmLeave });
  return { explorer, query, navigate, confirmLeave, ...stub };
}

describe('placeFromQuery / placeToQuery', () => {
  it('ramène les valeurs inconnues à leur défaut', () => {
    expect(placeFromQuery({ folder: 'x', type: 'pdf', sort: 'bad', view: 'cards', media: '7' })).toEqual({
      folder: null,
      search: '',
      type: '',
      sort: 'recent',
      view: 'grid',
      trash: false,
      missingAlt: false,
      media: 7,
    });
  });

  it('n’écrit que ce qui diffère du défaut, la recherche remplaçant le dossier', () => {
    const place = placeFromQuery({ folder: '3', search: 'plage', sort: 'az', alt: '1', view: 'list' });
    expect(placeToQuery(place)).toEqual({ search: 'plage', alt: '1', sort: 'az', view: 'list' });
    expect(placeToQuery({ ...place, trash: true, media: 4 })).toEqual({ trash: '1', view: 'list', media: '4' });
  });
});

describe('createMediaExplorer', () => {
  it('lit l’arbre, les sous-dossiers, la première page et les compteurs', async () => {
    const { explorer, mock } = setup();
    await explorer.load();
    expect(explorer.folders.value.map((folder) => folder.id)).toEqual([1, 3]);
    expect(explorer.medias.value).toHaveLength(2);
    expect(explorer.total.value).toBe(30);
    expect(explorer.hasMore.value).toBe(true);
    // corbeille : médias et dossiers ; médiathèque : racine et dossiers de premier niveau
    expect(explorer.counts.value).toEqual({ trash: 4, missingAlt: 5, library: 5 + 4 + 1 });
    expect(mock.getCollection).toHaveBeenCalledWith('/admin/medias', {
      'order[createdAt]': 'desc',
      search: undefined,
      folder: undefined,
      type: undefined,
      missingAlt: undefined,
      page: 1,
      itemsPerPage: 24,
    });
  });

  it('range l’arbre par parent et donne le sous-arbre d’un dossier', async () => {
    const { explorer } = setup();
    await explorer.load();
    expect(explorer.childrenOf(null).map((folder) => folder.id)).toEqual([1, 3]);
    expect(explorer.childrenOf(1).map((folder) => folder.id)).toEqual([2]);
    expect([...explorer.subtreeIds(1)]).toEqual([1, 2]);
  });

  it('ajoute la page suivante sans doublon', async () => {
    const { explorer, mock } = setup((path, params) => {
      if (params.tree || path === '/admin/media_folders' || params.itemsPerPage === 1) return { members: [] };
      return params.page === 2
        ? { members: [mediaOf(11), mediaOf(12)], total: 3, lastPage: 2 }
        : { members: [mediaOf(10), mediaOf(11)], total: 3, lastPage: 2 };
    });
    await explorer.load();
    await explorer.loadMore();
    expect(explorer.medias.value.map((media) => media.id)).toEqual([10, 11, 12]);
    expect(explorer.hasMore.value).toBe(false);
    await explorer.loadMore();
    expect(mock.getCollection.mock.calls.filter(([, query]) => query?.page === 2)).toHaveLength(1);
  });

  it('cherche dans toute la médiathèque, sans dossier ni sous-dossiers avec un type', async () => {
    const { explorer, query, mock } = setup();
    query.value = { search: 'plage', type: 'img', folder: '3' };
    await explorer.load();
    expect(explorer.folders.value).toEqual([]);
    expect(mock.getCollection).toHaveBeenCalledWith(
      '/admin/medias',
      expect.objectContaining({ search: 'plage', folder: undefined, type: 'img' })
    );
  });

  it('recharge et vide la sélection quand l’endroit change, pas en ouvrant un média', async () => {
    const { explorer, query, mock } = setup();
    await explorer.load();
    explorer.toggle('m:10', true);
    const calls = mock.getCollection.mock.calls.length;
    query.value = { media: '10' };
    await nextTick();
    expect(mock.getCollection.mock.calls.length).toBe(calls);
    query.value = { folder: '1' };
    await nextTick();
    expect(explorer.selected.value.size).toBe(0);
    expect(mock.getCollection.mock.calls.length).toBeGreaterThan(calls);
  });

  it('demande l’accord avant de fermer le média ouvert', async () => {
    const { explorer, query, navigate, confirmLeave } = setup();
    query.value = { media: '10' };
    confirmLeave.mockResolvedValueOnce(false);
    expect(await explorer.openFolder(1)).toBe(false);
    expect(navigate).not.toHaveBeenCalled();
    expect(await explorer.openFolder(1)).toBe(true);
    expect(navigate).toHaveBeenCalledWith({ folder: '1' }, true);
  });

  it('garde l’arbre et les compteurs de la dernière lecture quand une plus ancienne répond après', async () => {
    const { explorer, mock } = setup();
    await explorer.load();
    const created = folderOf(4, { name: 'Captures', mediaCount: 3 });
    const fallback = mock.getCollection.getMockImplementation()!;
    let releaseOld: () => void = () => undefined;
    mock.getCollection.mockImplementationOnce(async (path: string, query: ApiQuery = {}) => {
      await new Promise<void>((resolve) => (releaseOld = resolve));
      return fallback(path, query);
    });
    const old = explorer.refresh();
    mock.getCollection.mockImplementation(async (path: string, query: ApiQuery = {}) =>
      query.tree ? { members: [photos, summer, logos, created], total: 4, page: 1, lastPage: 1 } : fallback(path, query)
    );
    await explorer.refresh();
    releaseOld();
    await old;
    expect(explorer.childrenOf(null).map((folder) => folder.id)).toEqual([1, 3, 4]);
    expect(explorer.counts.value.library).toBe(5 + 4 + 1 + 3);
  });

  it('coche une plage avec Majuscule, dans l’ordre affiché', async () => {
    const { explorer } = setup();
    await explorer.load();
    explorer.toggle('f:1', true);
    explorer.toggle('m:11', true, true);
    expect([...explorer.selected.value]).toEqual(['f:1', 'f:3', 'm:10', 'm:11']);
    explorer.toggle('m:10', false);
    expect(explorer.selected.value.has('m:10')).toBe(false);
  });
});
