/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Actions sur des dossiers et des médias de la médiathèque : une requête par élément (ses propres droits, son journal),
 * bilan dans une notification, éléments refusés gardés sélectionnés
 */
import { notify } from '@/vue/Composables/Global/toast';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { notifyResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';
import {
  FOLDER_COLLECTION,
  MEDIA_COLLECTION,
  type MediaExplorer,
} from '@/vue/Composables/Admin/Media/useMediaExplorer';
import { parseMediaKey, type MediaKey } from '@/vue/Composables/Admin/Media/mediaFormat';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { ConfirmRequest } from '@/vue/Composables/Admin/useConfirm';
import type { Translator } from '@/vue/Composables/Admin/useTranslate';
import type { AdminMedia, AdminMediaFolder } from '@/ts/Admin/Api/AdminMedia.type';

/** Requêtes envoyées en même temps */
const CONCURRENCY = 4;

export interface MediaActionsDeps {
  api: ApiClient;
  t: Translator['t'];
  confirm: (request: ConfirmRequest) => Promise<boolean>;
  explorer: MediaExplorer;
  /** Préfixe de l'API (/api/v2), pour les IRI envoyées */
  apiPrefix: string;
  /** Ouvre un fichier téléchargé, remplacé dans les tests */
  save?: (url: string, filename: string) => void;
}

export interface MediaActions {
  /** IRI d'un dossier, null pour la racine */
  folderIri(id: number | null): string | null;
  mediaIri(id: number): string;
  move(keys: MediaKey[], destination: number | null): Promise<void>;
  trash(keys: MediaKey[]): Promise<void>;
  restore(keys: MediaKey[]): Promise<void>;
  remove(keys: MediaKey[]): Promise<void>;
  emptyTrash(): Promise<void>;
  download(keys: MediaKey[]): Promise<void>;
  /** Médias connus hors de la page affichée (panneau ouvert sur un média) */
  remember(media: AdminMedia): void;
}

interface Outcome {
  done: MediaKey[];
  failed: { key: MediaKey; error: ApiError }[];
}

/**
 * Ouvre une adresse en téléchargement sous le nom donné
 * @param url
 * @param filename
 */
function saveFile(url: string, filename: string): void {
  const link = document.createElement('a');
  link.href = url;
  link.download = filename;
  link.rel = 'noopener';
  document.body.append(link);
  link.click();
  link.remove();
}

/**
 * Crée les actions
 * @param deps
 */
export function createMediaActions(deps: MediaActionsDeps): MediaActions {
  const { api, t, explorer } = deps;
  const save = deps.save ?? saveFile;
  const remembered = new Map<number, AdminMedia>();

  const folderIri = (id: number | null): string | null =>
    id === null ? null : `${deps.apiPrefix}${FOLDER_COLLECTION}/${id}`;
  const mediaIri = (id: number): string => `${deps.apiPrefix}${MEDIA_COLLECTION}/${id}`;
  const pathOf = (key: MediaKey): string => {
    const { folder, id } = parseMediaKey(key);
    return `${folder ? FOLDER_COLLECTION : MEDIA_COLLECTION}/${id}`;
  };
  const mediaOf = (id: number): AdminMedia | undefined =>
    explorer.medias.value.find((media) => media.id === id) ?? remembered.get(id);
  const folderOf = (id: number): AdminMediaFolder | undefined =>
    explorer.folders.value.find((folder) => folder.id === id) ?? explorer.folderById(id);

  const run = async (keys: MediaKey[], fn: (key: MediaKey) => Promise<unknown>): Promise<Outcome> => {
    const outcome: Outcome = { done: [], failed: [] };
    let next = 0;
    const worker = async (): Promise<void> => {
      while (next < keys.length) {
        const key = keys[next++];
        try {
          await fn(key);
          outcome.done.push(key);
        } catch (caught) {
          outcome.failed.push({ key, error: caught instanceof ApiError ? caught : ApiError.fromNetwork(caught) });
        }
      }
    };
    await Promise.all(Array.from({ length: Math.min(CONCURRENCY, keys.length) }, worker));
    return outcome;
  };

  /**
   * Bilan : réussites, puis refus avec le message de l'API du premier ; la page est relue et les refusés restent
   * sélectionnés, sauf si l'utilisateur a changé la sélection pendant la relecture
   */
  const finish = async (
    outcome: Outcome,
    done: (count: number) => string,
    failed: (count: number) => string,
    deleted: boolean = false
  ): Promise<void> => {
    if (outcome.done.length) {
      notify('success', done(outcome.done.length));
    }
    if (outcome.failed.length) {
      const first = outcome.failed[0].error;
      notify('danger', failed(outcome.failed.length), first.detail ?? first.title);
    }
    const ids = outcome.done.map((key) => parseMediaKey(key)).filter((item) => !item.folder);
    if (ids.length) {
      notifyResourceChange(MEDIA_COLLECTION, { ids: ids.map((item) => item.id), deleted, source: explorer });
    }
    const before = explorer.selected.value;
    await explorer.refresh();
    const current = explorer.selected.value;
    if (current === before) {
      explorer.setSelection(outcome.failed.map((item) => item.key));
    } else {
      explorer.setSelection([...current].filter((key) => !outcome.done.includes(key)));
    }
  };

  const usedMedias = (keys: MediaKey[]): AdminMedia[] =>
    keys
      .map(parseMediaKey)
      .filter((item) => !item.folder)
      .map((item) => mediaOf(item.id))
      .filter((media): media is AdminMedia => media !== undefined && media.usageCount > 0);

  const removeAll = async (keys: MediaKey[], all: boolean): Promise<void> => {
    if (!keys.length) return;
    const confirmed = await deps.confirm({
      title: all ? t('media.dialog.empty_trash_title') : t('media.dialog.delete_title', { count: keys.length }),
      message: all
        ? t('media.dialog.empty_trash_text', { count: keys.length })
        : t('media.dialog.delete_text', { count: keys.length }),
      tone: 'danger',
      icon: 'trash',
      confirmLabel: all ? t('media.dialog.empty_trash_confirm') : t('media.dialog.delete_confirm'),
      confirmIcon: 'trash',
    });
    if (!confirmed) return;
    const outcome = await run(keys, (key) => api.delete(pathOf(key)));
    await finish(
      outcome,
      (count) => t('media.notify.deleted', { count }),
      (count) => t('media.notify.not_deleted', { count }),
      true
    );
  };

  return {
    folderIri,
    mediaIri,
    async move(keys: MediaKey[], destination: number | null): Promise<void> {
      const target = folderIri(destination);
      const outcome = await run(keys, (key) =>
        api.patch(pathOf(key), parseMediaKey(key).folder ? { parent: target } : { folder: target })
      );
      const name = destination === null ? t('media.explorer.root') : (explorer.folderById(destination)?.name ?? '');
      await finish(
        outcome,
        (count) => t('media.notify.moved', { count, folder: name }),
        (count) => t('media.notify.not_moved', { count })
      );
    },
    async trash(keys: MediaKey[]): Promise<void> {
      const used = usedMedias(keys);
      if (used.length) {
        const confirmed = await deps.confirm({
          title: t('media.dialog.trash_title'),
          message: t('media.dialog.trash_used', {
            count: used.length,
            title: used[0].title,
            usages: used.reduce((sum, media) => sum + media.usageCount, 0),
          }),
          tone: 'danger',
          icon: 'trash',
          confirmLabel: t('media.dialog.trash_confirm'),
          confirmIcon: 'trash',
        });
        if (!confirmed) return;
      }
      const outcome = await run(keys, (key) => api.patch(pathOf(key), { trashed: true }));
      await finish(
        outcome,
        (count) => t('media.notify.trashed', { count }),
        (count) => t('media.notify.not_trashed', { count })
      );
    },
    async restore(keys: MediaKey[]): Promise<void> {
      let toRoot = 0;
      const outcome = await run(keys, async (key) => {
        const { folder, id } = parseMediaKey(key);
        const before = folder ? folderOf(id)?.folderPath : mediaOf(id)?.folderPath;
        const after = await api.patch<{ folderPath: unknown[] }>(pathOf(key), { trashed: false });
        if ((before?.length ?? 0) > 0 && after.folderPath.length === 0) toRoot++;
      });
      await finish(
        outcome,
        (count) => t('media.notify.restored', { count }),
        (count) => t('media.notify.not_restored', { count })
      );
      if (toRoot) {
        notify('info', t('media.notify.restored_root', { count: toRoot }));
      }
    },
    remove: (keys: MediaKey[]) => removeAll(keys, false),
    async emptyTrash(): Promise<void> {
      const keys: MediaKey[] = [];
      for (const [path, prefix] of [
        [FOLDER_COLLECTION, 'f'],
        [MEDIA_COLLECTION, 'm'],
      ] as const) {
        for (let current = 1, last = 1; current <= last; current++) {
          const result = await api.getCollection<{ id: number }>(path, {
            trash: true,
            page: current,
            itemsPerPage: 100,
          });
          keys.push(...result.members.map((item) => `${prefix}:${item.id}` as MediaKey));
          last = result.lastPage;
        }
      }
      await removeAll(keys, true);
    },
    async download(keys: MediaKey[]): Promise<void> {
      const items = keys.map(parseMediaKey);
      const single = items.length === 1 && !items[0].folder ? mediaOf(items[0].id) : undefined;
      if (single?.url) {
        save(single.url, single.name);
        return;
      }
      try {
        const file = await api.postFile('/admin/media_archives', {
          medias: items.filter((item) => !item.folder).map((item) => mediaIri(item.id)),
          folders: items.filter((item) => item.folder).map((item) => folderIri(item.id)),
        });
        const url = URL.createObjectURL(file.blob);
        save(url, file.filename ?? 'mediatheque.zip');
        window.setTimeout(() => URL.revokeObjectURL(url), 60_000);
      } catch (caught) {
        const error = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);
        notify('danger', t('media.notify.download_failed'), error.detail ?? error.title);
      }
    },
    remember(media: AdminMedia): void {
      remembered.set(media.id, media);
    },
  };
}
