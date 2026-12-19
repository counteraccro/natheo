import { describe, expect, it, vi } from 'vitest';
import { createMediaUpload } from '@/vue/Composables/Admin/Media/useMediaUpload';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { apiStub, mediaOf } from '@tests/vue/Composables/Admin/Media/support';
import type { ApiUploadOptions } from '@/vue/Composables/Global/Api/ApiClient';

const t = (key: string, params?: Record<string, unknown>): string =>
  params ? `${key}(${JSON.stringify(params)})` : key;
const limits = { extensions: ['png', 'pdf', 'mp4'], videoExtensions: ['mp4'], maxSize: 100, videoMaxSize: 1000 };
const file = (name: string, size: number = 10): File => new File([new Uint8Array(size)], name);
const flush = () => new Promise((resolve) => setTimeout(resolve, 0));

/** Envois tenus en attente, résolus ou rejetés par le test */
function pendingUploads() {
  const calls: {
    form: FormData;
    options: ApiUploadOptions;
    resolve: (v: unknown) => void;
    reject: (e: unknown) => void;
  }[] = [];
  const upload = vi.fn(
    (_path: string, form: FormData, options: ApiUploadOptions = {}) =>
      new Promise((resolve, reject) => calls.push({ form, options, resolve, reject }))
  );
  return { calls, upload };
}

function setup(readVideo = vi.fn(async () => ({ width: 640, height: 360, duration: 12, cover: new Blob(['c']) }))) {
  const stub = apiStub(() => ({ members: [] }));
  const pending = pendingUploads();
  stub.mock.upload = pending.upload;
  const onUploaded = vi.fn();
  const upload = createMediaUpload({
    api: stub.api,
    t,
    limits,
    locale: 'en',
    folderIri: (id) => (id === null ? null : `/api/v2/admin/media_folders/${id}`),
    onUploaded,
    readVideo,
  });
  return { ...stub, calls: pending.calls, upload, onUploaded, readVideo };
}

describe('createMediaUpload', () => {
  it('refuse aussitôt un type ou un poids non accepté', () => {
    const { upload, calls } = setup();
    const [type, size] = upload.add([file('a.exe'), file('b.png', 200)], null);
    expect(type).toMatchObject({ status: 'error' });
    expect(type.error).toContain('media.upload.error_type');
    expect(size.error).toContain('media.upload.error_size');
    expect(calls).toHaveLength(0);
    expect(upload.accept).toBe('.png,.pdf,.mp4');
  });

  it('envoie trois fichiers à la fois, avec dossier et progression', async () => {
    const { upload, calls, onUploaded } = setup();
    const items = upload.add([file('1.png'), file('2.png'), file('3.png'), file('4.png')], 7);
    await flush();
    expect(calls).toHaveLength(3);
    expect(items[3].status).toBe('wait');
    expect(calls[0].form.get('folder')).toBe('/api/v2/admin/media_folders/7');
    calls[0].options.onProgress?.(0.5);
    expect(items[0].progress).toBe(50);
    calls[0].resolve(mediaOf(1));
    await flush();
    expect(items[0]).toMatchObject({ status: 'done', progress: 100 });
    expect(onUploaded).toHaveBeenCalledOnce();
    expect(calls).toHaveLength(4);
    expect(upload.running.value).toBe(true);
  });

  it('joint dimensions, durée et couverture lues dans une vidéo', async () => {
    const { upload, calls, readVideo } = setup();
    upload.add([file('clip.mp4')], null);
    await flush();
    expect(readVideo).toHaveBeenCalledOnce();
    expect(calls[0].form.get('folder')).toBeNull();
    expect(calls[0].form.get('width')).toBe('640');
    expect(calls[0].form.get('duration')).toBe('12');
    expect(calls[0].form.get('cover')).toBeInstanceOf(Blob);
  });

  it('propose un doublon puis l’envoie quand même sur demande', async () => {
    const { upload, calls, mock } = setup();
    mock.get.mockResolvedValueOnce(mediaOf(3, { title: 'Plage' }));
    const [item] = upload.add([file('a.png')], null);
    await flush();
    calls[0].reject(new ApiError(409, 'Conflit', 'Déjà présent', { instance: '/api/v2/admin/medias/3' }));
    await flush();
    expect(item.status).toBe('duplicate');
    expect(item.duplicateOf?.title).toBe('Plage');
    upload.addDuplicate(item);
    await flush();
    expect(calls[1].form.get('allowDuplicate')).toBe('true');
  });

  it('traduit les refus du serveur web et propose de réessayer une coupure', async () => {
    const { upload, calls } = setup();
    const [large, cut] = upload.add([file('a.png'), file('b.png')], null);
    await flush();
    calls[0].reject(new ApiError(413, 'Payload Too Large'));
    calls[1].reject(new ApiError(0, 'Network error'));
    await flush();
    expect(large).toMatchObject({ status: 'error', error: 'media.upload.error_too_large', retry: false });
    expect(cut).toMatchObject({ status: 'error', error: 'media.upload.error_interrupted', retry: true });
    upload.retry(cut);
    await flush();
    expect(calls).toHaveLength(3);
  });

  it('donne les messages d’un 422', async () => {
    const { upload, calls } = setup();
    const [item] = upload.add([file('a.png')], null);
    await flush();
    calls[0].reject(
      new ApiError(422, 'Invalide', null, { violations: [{ propertyPath: 'file', message: 'Fichier vide.' }] })
    );
    await flush();
    expect(item.error).toBe('Fichier vide.');
  });

  it('vide la file sans retirer les envois en cours', async () => {
    const { upload } = setup();
    upload.add([file('a.exe'), file('b.png')], null);
    await flush();
    upload.clear();
    expect(upload.items.map((item) => item.file.name)).toEqual(['b.png']);
  });
});
