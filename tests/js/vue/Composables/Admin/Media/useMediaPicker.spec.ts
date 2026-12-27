import { describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import {
  acceptsFile,
  canPickMedia,
  createMediaPicker,
  pickerChoice,
  type MediaPickerType,
} from '@/vue/Composables/Admin/Media/useMediaPicker';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { apiStub, folderOf, mediaOf } from '@tests/vue/Composables/Admin/Media/support';
import type { ApiQuery } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminContext } from '@/vue/Composables/Admin/useAdminContext';

const t = (key: string): string => key;
const limits = { extensions: ['png', 'pdf'], videoExtensions: [], maxSize: 100, videoMaxSize: 100 };
const flush = () => new Promise((resolve) => setTimeout(resolve, 0));
const photos = folderOf(1, { name: 'Photos' });

function setup(type: MediaPickerType = 'img', withUpload: boolean = true) {
  const stub = apiStub((path, query: ApiQuery) => {
    if (path === '/admin/media_folders') return { members: query.parent === undefined ? [photos] : [] };
    return { members: [mediaOf(10), mediaOf(11)], total: 30, lastPage: 2 };
  });
  const picker = createMediaPicker({
    api: stub.api,
    type,
    locale: 'en',
    upload: withUpload
      ? { t, limits, locale: 'en', folderIri: (id) => (id === null ? null : `/api/v2/admin/media_folders/${id}`) }
      : undefined,
  });
  return { picker, ...stub };
}

describe('createMediaPicker', () => {
  it('lit les dossiers et les médias du type, titres dans la langue du texte', async () => {
    const { picker, mock } = setup();
    await picker.load();
    expect(picker.folders.value.map((folder) => folder.id)).toEqual([1]);
    expect(picker.medias.value).toHaveLength(2);
    expect(picker.hasMore.value).toBe(true);
    expect(mock.getCollection).toHaveBeenCalledWith('/admin/medias', {
      type: 'img',
      locale: 'en',
      search: undefined,
      folder: undefined,
      'order[createdAt]': 'desc',
      itemsPerPage: 24,
      page: 1,
    });
  });

  it('ouvre un dossier, remonte par le chemin et cherche dans toute la médiathèque sans dossiers', async () => {
    const { picker, mock } = setup();
    picker.openFolder({ id: 1, name: 'Photos' });
    picker.openFolder({ id: 2, name: 'Été' });
    await flush();
    expect(picker.path.value.map((item) => item.name)).toEqual(['Photos', 'Été']);
    expect(mock.getCollection).toHaveBeenLastCalledWith('/admin/medias', expect.objectContaining({ folder: 2 }));
    picker.openFolder({ id: 1, name: 'Photos' });
    await flush();
    expect(picker.path.value.map((item) => item.id)).toEqual([1]);
    picker.search.value = 'plage';
    await flush();
    expect(picker.folders.value).toEqual([]);
    expect(mock.getCollection).toHaveBeenLastCalledWith(
      '/admin/medias',
      expect.objectContaining({ search: 'plage', folder: undefined })
    );
  });

  it('ajoute la page suivante sans doublon', async () => {
    const { picker, mock } = setup();
    await picker.load();
    mock.getCollection.mockResolvedValueOnce({ members: [mediaOf(11), mediaOf(12)], total: 30, page: 2, lastPage: 2 });
    await picker.loadMore();
    expect(picker.medias.value.map((media) => media.id)).toEqual([10, 11, 12]);
    expect(picker.hasMore.value).toBe(false);
  });

  it('choisit le média envoyé dans le dossier ouvert, sans les fichiers d’un autre type', async () => {
    const { picker, mock } = setup();
    mock.upload.mockResolvedValueOnce(mediaOf(20, { title: 'Nouvelle' }));
    picker.openFolder({ id: 1, name: 'Photos' });
    picker.addFiles([
      new File(['x'], 'a.png', { type: 'image/png' }),
      new File(['x'], 'b.pdf', { type: 'application/pdf' }),
    ]);
    await flush();
    expect(mock.upload).toHaveBeenCalledTimes(1);
    const form = mock.upload.mock.calls[0][1] as FormData;
    expect(form.get('folder')).toBe('/api/v2/admin/media_folders/1');
    expect(picker.chosen.value?.id).toBe(20);
  });

  it('choisit le média déjà présent à la place d’un doublon, relu dans la langue du texte', async () => {
    const { picker, mock } = setup();
    mock.upload.mockRejectedValueOnce(
      new ApiError(409, 'Conflit', 'Déjà présent', { instance: '/api/v2/admin/medias/3' })
    );
    mock.get.mockResolvedValueOnce(mediaOf(3, { title: 'Plage' }));
    mock.get.mockResolvedValueOnce(mediaOf(3, { title: 'Beach', alt: 'Sand' }));
    picker.addFiles([new File(['x'], 'a.png', { type: 'image/png' })]);
    await flush();
    await flush();
    expect(mock.get).toHaveBeenLastCalledWith('/admin/medias/3', { locale: 'en' });
    expect(picker.chosen.value?.alt).toBe('Sand');
    expect(picker.upload!.items).toHaveLength(0);
  });

  it('n’envoie rien sans le droit d’ajouter', async () => {
    const { picker, mock } = setup('img', false);
    expect(picker.upload).toBeNull();
    picker.addFiles([new File(['x'], 'a.png', { type: 'image/png' })]);
    await nextTick();
    expect(mock.upload).not.toHaveBeenCalled();
  });
});

describe('createMediaPicker : choix multiple', () => {
  const multiple = (taken: number[], max: number) => {
    const { api } = apiStub(() => ({ members: [] }));
    return createMediaPicker({ api, type: 'img', locale: 'fr', multiple: { taken: () => taken, max: () => max } });
  };

  it('garde l’ordre du choix, sans les médias pris ni au-delà du maximum', () => {
    const picker = multiple([1], 2);
    [1, 3, 2, 4].forEach((id) => picker.toggle(mediaOf(id)));
    expect(picker.isTaken(mediaOf(1))).toBe(true);
    expect(picker.selection.value.map((media) => media.id)).toEqual([3, 2]);
    picker.toggle(mediaOf(3));
    picker.toggle(mediaOf(4));
    expect(picker.selection.value.map((media) => media.id)).toEqual([2, 4]);
    expect(picker.chosen.value).toBeNull();
  });
});

describe('useMediaPicker : aides', () => {
  it('trie les fichiers par type proposé', () => {
    const image = new File(['x'], 'a.png', { type: 'image/png' });
    const pdf = new File(['x'], 'a.pdf', { type: 'application/pdf' });
    const video = new File(['x'], 'a.mp4', { type: 'video/mp4' });
    expect([acceptsFile(image, 'img'), acceptsFile(pdf, 'img')]).toEqual([true, false]);
    expect([acceptsFile(image, 'file'), acceptsFile(pdf, 'file'), acceptsFile(video, 'file')]).toEqual([
      false,
      true,
      false,
    ]);
    expect([acceptsFile(image, 'video'), acceptsFile(pdf, 'video'), acceptsFile(video, 'video')]).toEqual([
      false,
      false,
      true,
    ]);
  });

  it('rend le média choisi, texte alternatif vide sans valeur', () => {
    expect(pickerChoice(mediaOf(4, { title: 'Plage', alt: null }))).toMatchObject({
      id: 4,
      title: 'Plage',
      alt: '',
      url: '/assets/medias/4.png',
    });
  });

  it('propose le sélecteur avec le module visible et la liste permise', () => {
    const context = (visible: boolean, allowed: boolean) =>
      ({
        menu: { isModuleVisible: vi.fn(() => visible) },
        can: { canOperation: vi.fn(() => allowed) },
      }) as unknown as AdminContext;
    expect(canPickMedia(context(true, true))).toBe(true);
    expect(canPickMedia(context(false, true))).toBe(false);
    expect(canPickMedia(context(true, false))).toBe(false);
    expect(canPickMedia(null)).toBe(false);
  });
});
