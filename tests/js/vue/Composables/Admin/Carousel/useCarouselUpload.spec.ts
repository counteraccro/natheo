import { describe, expect, it, vi } from 'vitest';
import { createCarouselUpload } from '@/vue/Composables/Admin/Carousel/useCarouselUpload';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { apiStub, folderOf, mediaOf } from '@tests/vue/Composables/Admin/Media/support';
import type { AdminMediaFolder } from '@/ts/Admin/Api/AdminMedia.type';

const flush = () => new Promise((resolve) => setTimeout(resolve, 0));
const png = (name: string): File => new File(['x'], name, { type: 'image/png' });

function setup(folders: AdminMediaFolder[] = [], canCreateFolder: boolean = true) {
  const stub = apiStub(() => ({ members: folders }));
  stub.mock.post.mockResolvedValue(folderOf(9, { name: 'Carrousels' }));
  let id = 20;
  stub.mock.upload.mockImplementation(async () => mediaOf(id++));
  const onImage = vi.fn();
  const onFolderCreated = vi.fn();
  const onFolderMissing = vi.fn();
  const sender = createCarouselUpload({
    api: stub.api,
    t: (key: string) => key,
    limits: { extensions: ['png'], videoExtensions: [], maxSize: 100, videoMaxSize: 100 },
    locale: 'fr',
    folderIri: (folder) => (folder === null ? null : `/folders/${folder}`),
    folderName: 'Carrousels',
    canCreateFolder,
    onImage,
    onFolderCreated,
    onFolderMissing,
  });
  const targets = () => stub.mock.upload.mock.calls.map((call) => (call[1] as FormData).get('folder'));
  return { sender, onImage, onFolderCreated, onFolderMissing, targets, mock: stub.mock };
}

describe('createCarouselUpload', () => {
  it('envoie dans le dossier de la racine, sans tenir compte de la casse ni d’un sous-dossier du même nom', async () => {
    const nested = folderOf(3, { name: 'Carrousels', folderPath: [{ id: 1, name: 'Photos' }] });
    const { sender, targets, mock, onImage } = setup([nested, folderOf(4, { name: 'carrousels' })]);
    await sender.send([png('a.png')]);
    await flush();
    expect(targets()).toEqual(['/folders/4']);
    expect(mock.post).not.toHaveBeenCalled();
    expect(onImage).toHaveBeenCalledWith(expect.objectContaining({ id: 20 }), 1);
  });

  it('crée le dossier une seule fois', async () => {
    const { sender, targets, mock, onFolderCreated } = setup();
    await Promise.all([sender.send([png('a.png')]), sender.send([png('b.png')])]);
    await flush();
    expect(mock.post).toHaveBeenCalledExactlyOnceWith('/admin/media_folders', { name: 'Carrousels' });
    expect(onFolderCreated).toHaveBeenCalledOnce();
    expect(targets()).toEqual(['/folders/9', '/folders/9']);
  });

  it('envoie à la racine sans dossier possible et le signale', async () => {
    const closed = setup([], false);
    await closed.sender.send([png('a.png')]);
    const failing = setup();
    failing.mock.post.mockRejectedValue(new ApiError(403, 'Refusé', 'Refusé', null));
    await failing.sender.send([png('a.png')]);
    await flush();
    expect([closed.targets(), failing.targets()]).toEqual([[null], [null]]);
    expect(closed.onFolderMissing).toHaveBeenCalledOnce();
    expect(failing.onFolderMissing).toHaveBeenCalledOnce();
  });

  it('reprend une image déjà présente dans la médiathèque', async () => {
    const { sender, mock, onImage } = setup([folderOf(4, { name: 'Carrousels' })]);
    mock.upload.mockRejectedValueOnce(new ApiError(409, 'Conflit', 'Présent', { instance: '/api/v2/admin/medias/3' }));
    mock.get.mockResolvedValueOnce(mediaOf(3));
    await sender.send([png('a.png')]);
    await flush();
    await flush();
    expect(onImage).toHaveBeenCalledWith(expect.objectContaining({ id: 3 }), 1);
    expect(sender.upload.items).toHaveLength(0);
  });
});
