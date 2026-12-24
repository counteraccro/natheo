/**
 * @author Gourdon Aymeric
 * @version 1.0
 * File d'envoi de la médiathèque : contrôle du type et du poids, trois envois en même temps, progression, doublons
 * proposés à l'utilisateur, erreurs du serveur web traduites et envoi à refaire
 */
import { computed, reactive, type ComputedRef } from 'vue';
import type { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { toApiError } from '@/vue/Composables/Global/Api/notifyApiError';
import { violationsFrom } from '@/vue/Composables/Admin/Ui/useFormErrors';
import { formatSize } from '@/vue/Composables/Admin/Screen/screenFormat';
import { readVideo, type VideoMetadata } from '@/vue/Composables/Admin/Media/videoFrame';
import { MEDIA_COLLECTION } from '@/vue/Composables/Admin/Media/useMediaExplorer';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { Translator } from '@/vue/Composables/Admin/useTranslate';
import type { AdminBootstrapMediaUpload } from '@/ts/Admin/App/AdminBootstrap.type';
import type { AdminMedia } from '@/ts/Admin/Api/AdminMedia.type';

/** Envois en même temps */
export const UPLOAD_CONCURRENCY = 3;

export type UploadStatus = 'wait' | 'run' | 'done' | 'error' | 'duplicate';

export interface UploadItem {
  id: number;
  file: File;
  /** Dossier de destination, null pour la racine */
  folder: number | null;
  status: UploadStatus;
  /** Pourcentage envoyé */
  progress: number;
  error: string | null;
  /** L'envoi peut être refait (coupure, délai) */
  retry: boolean;
  /** Média identique déjà présent */
  duplicateOf: AdminMedia | null;
  allowDuplicate: boolean;
  /** Média créé */
  media: AdminMedia | null;
}

export interface MediaUploadDeps {
  api: ApiClient;
  t: Translator['t'];
  limits: AdminBootstrapMediaUpload;
  locale: string;
  /** IRI d'un dossier, null pour la racine */
  folderIri: (id: number | null) => string | null;
  /** Appelé après chaque média ajouté */
  onUploaded?: (media: AdminMedia, item: UploadItem) => void;
  /** Lecture d'une vidéo, remplacée dans les tests */
  readVideo?: (file: File) => Promise<VideoMetadata>;
}

export interface MediaUpload {
  items: UploadItem[];
  running: ComputedRef<boolean>;
  doneCount: ComputedRef<number>;
  /** Ajoute des fichiers à la file ; refusés aussitôt s'ils ne conviennent pas */
  add(files: File[], folder: number | null): UploadItem[];
  retry(item: UploadItem): void;
  /** Envoie quand même un fichier déjà présent */
  addDuplicate(item: UploadItem): void;
  dismiss(item: UploadItem): void;
  /** Vide la file, envois en cours exceptés */
  clear(): void;
  /** Types acceptés par la fenêtre de choix (attribut accept) */
  accept: string;
  /** Rappel des types et poids acceptés */
  hint: string;
}

const extensionOf = (name: string): string => (name.includes('.') ? (name.split('.').pop() ?? '').toLowerCase() : '');

/**
 * Crée la file d'envoi
 * @param deps
 */
export function createMediaUpload(deps: MediaUploadDeps): MediaUpload {
  const { api, t, limits } = deps;
  const read = deps.readVideo ?? readVideo;
  const items = reactive<UploadItem[]>([]);
  let sequence = 0;

  const isVideo = (extension: string): boolean => limits.videoExtensions.includes(extension);
  const size = (bytes: number): string => formatSize(bytes, deps.locale);

  const refusal = (file: File): string | null => {
    const extension = extensionOf(file.name);
    if (!limits.extensions.includes(extension)) {
      return t('media.upload.error_type', { extension: extension || '—', extensions: limits.extensions.join(', ') });
    }
    const max = isVideo(extension) ? limits.videoMaxSize : limits.maxSize;
    return file.size > max ? t('media.upload.error_size', { size: size(file.size), max: size(max) }) : null;
  };

  const messageOf = (error: ApiError): { text: string; retry: boolean } => {
    if (error.status === 413) return { text: t('media.upload.error_too_large'), retry: false };
    if (error.status === 0 || error.status === 408 || error.status === 504) {
      return { text: t('media.upload.error_interrupted'), retry: true };
    }
    const violations = error.status === 422 ? violationsFrom(error.body) : [];
    if (violations.length) return { text: violations.map((violation) => violation.message).join(' '), retry: false };
    return { text: error.detail ?? error.title, retry: error.status >= 500 };
  };

  const formOf = async (item: UploadItem): Promise<FormData> => {
    const form = new FormData();
    form.append('file', item.file, item.file.name);
    const folder = deps.folderIri(item.folder);
    if (folder !== null) form.append('folder', folder);
    if (item.allowDuplicate) form.append('allowDuplicate', 'true');
    if (isVideo(extensionOf(item.file.name))) {
      const video = await read(item.file);
      if (video.width !== null) form.append('width', String(video.width));
      if (video.height !== null) form.append('height', String(video.height));
      if (video.duration !== null) form.append('duration', String(video.duration));
      if (video.cover) form.append('cover', video.cover, 'cover.webp');
    }
    return form;
  };

  const send = async (item: UploadItem): Promise<void> => {
    item.status = 'run';
    item.progress = 0;
    try {
      const media = await api.upload<AdminMedia>(MEDIA_COLLECTION, await formOf(item), {
        onProgress: (progress) => {
          item.progress = Math.min(99, Math.round(progress * 100));
        },
      });
      Object.assign(item, { status: 'done', progress: 100, media });
      deps.onUploaded?.(media, item);
    } catch (caught) {
      const error = toApiError(caught);
      const instance = (error.body as { instance?: unknown } | null)?.instance;
      if (error.status === 409 && typeof instance === 'string') {
        item.status = 'duplicate';
        item.duplicateOf = await api.get<AdminMedia>(instance).catch(() => null);
        return;
      }
      const message = messageOf(error);
      Object.assign(item, { status: 'error', error: message.text, retry: message.retry });
    }
  };

  const pump = (): void => {
    let running = items.filter((item) => item.status === 'run').length;
    for (const item of items) {
      if (running >= UPLOAD_CONCURRENCY) return;
      if (item.status === 'wait') {
        running++;
        void send(item).finally(pump);
      }
    }
  };

  const requeue = (item: UploadItem, change: Partial<UploadItem> = {}): void => {
    Object.assign(item, { status: 'wait', progress: 0, error: null, retry: false, duplicateOf: null, ...change });
    pump();
  };

  const accept = limits.extensions.map((extension) => '.' + extension).join(',');

  return {
    items,
    running: computed(() => items.some((item) => item.status === 'wait' || item.status === 'run')),
    doneCount: computed(() => items.filter((item) => item.status === 'done').length),
    add(files: File[], folder: number | null): UploadItem[] {
      const added = files.map((file) => {
        const error = refusal(file);
        items.push({
          id: ++sequence,
          file,
          folder,
          status: error === null ? 'wait' : 'error',
          progress: 0,
          error,
          retry: false,
          duplicateOf: null,
          allowDuplicate: false,
          media: null,
        });
        return items[items.length - 1];
      });
      pump();
      return added;
    },
    retry: (item: UploadItem) => requeue(item),
    addDuplicate: (item: UploadItem) => requeue(item, { allowDuplicate: true }),
    dismiss(item: UploadItem): void {
      const index = items.indexOf(item);
      if (index >= 0 && item.status !== 'run') items.splice(index, 1);
    },
    clear(): void {
      items.splice(0, items.length, ...items.filter((item) => item.status === 'run' || item.status === 'wait'));
    },
    accept,
    hint: t('media.upload.hint', { max: size(limits.maxSize), video_max: size(limits.videoMaxSize) }),
  };
}
