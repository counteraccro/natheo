/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture d'un fichier de log : informations et nombre de lignes par niveau, lignes paginées filtrées par niveau
 * et par texte, téléchargement et suppression
 */
import { onScopeDispose, ref, shallowRef, watch, type Ref, type ShallowRef } from 'vue';
import { notify } from '@/vue/Composables/Global/toast';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { createAdminCollection, type AdminCollection } from '@/vue/Composables/Admin/useAdminCollection';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useConfirm, type ConfirmRequest } from '@/vue/Composables/Admin/useConfirm';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { Translator } from '@/vue/Composables/Admin/useTranslate';
import type { AdminLogEntry, AdminLogFile, AdminLogLevelGroup } from '@/ts/Admin/Api/AdminLog.type';

/** Lignes lues par page */
export const LOG_ENTRIES_PER_PAGE = 50;

/** Attente après la frappe avant de chercher */
const SEARCH_DELAY = 300;

export interface LogViewerDeps {
  api: ApiClient;
  t: Translator['t'];
  confirm: (request: ConfirmRequest) => Promise<boolean>;
  /** Enregistrement du fichier téléchargé, remplacé dans les tests */
  save?: (blob: Blob, filename: string) => void;
}

export interface LogViewer {
  /** Fichier avec ses nombres de lignes, null pendant la lecture ou s'il n'existe plus */
  file: ShallowRef<AdminLogFile | null>;
  missing: Ref<boolean>;
  entries: AdminCollection<AdminLogEntry>;
  /** Groupe de niveaux affiché, vide pour tous */
  level: Ref<AdminLogLevelGroup | ''>;
  /** Texte saisi, envoyé à l'API après un court délai */
  term: Ref<string>;
  downloading: Ref<boolean>;
  load(): Promise<void>;
  download(): Promise<void>;
  /** Supprime le fichier après confirmation, vrai s'il est supprimé */
  remove(): Promise<boolean>;
}

/**
 * Enregistre un fichier reçu de l'API
 * @param blob
 * @param filename
 */
function saveBlob(blob: Blob, filename: string): void {
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = filename;
  link.rel = 'noopener';
  document.body.append(link);
  link.click();
  link.remove();
  window.setTimeout(() => URL.revokeObjectURL(url), 60_000);
}

/**
 * Crée la lecture du fichier
 * @param id identifiant du fichier
 * @param deps
 */
export function createLogViewer(id: string, deps: LogViewerDeps): LogViewer {
  const { api, t, confirm } = deps;
  const path = '/admin/log_files/' + encodeURIComponent(id);
  const file = shallowRef<AdminLogFile | null>(null);
  const missing = ref(false);
  const level = ref<AdminLogLevelGroup | ''>('');
  const term = ref('');
  const downloading = ref(false);
  const entries = createAdminCollection<AdminLogEntry>(api, path + '/entries', {
    itemsPerPage: LOG_ENTRIES_PER_PAGE,
    filters: { level: undefined },
  });

  const fail = (caught: unknown): void => {
    const error = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);
    notify('danger', error.title, error.detail ?? undefined);
  };

  watch(level, (value) => {
    entries.filters.level = value === '' ? undefined : value;
  });
  let timer: number | undefined;
  watch(term, (value) => {
    window.clearTimeout(timer);
    timer = window.setTimeout(() => {
      entries.search.value = value;
    }, SEARCH_DELAY);
  });
  onScopeDispose(() => window.clearTimeout(timer), true);

  return {
    file,
    missing,
    entries,
    level,
    term,
    downloading,
    async load(): Promise<void> {
      try {
        file.value = await api.get<AdminLogFile>(path);
        await entries.load();
      } catch (caught) {
        if (caught instanceof ApiError && caught.status === 404) missing.value = true;
        else fail(caught);
      }
    },
    async download(): Promise<void> {
      if (file.value === null) return;
      downloading.value = true;
      try {
        const received = await api.getFile(path + '/content');
        (deps.save ?? saveBlob)(received.blob, received.filename ?? file.value.path.split('/').pop() ?? 'log');
      } catch (caught) {
        fail(caught);
      } finally {
        downloading.value = false;
      }
    },
    async remove(): Promise<boolean> {
      const current = file.value;
      if (current === null) return false;
      const confirmed = await confirm({
        title: t('log.dialog.confirm_delete', { path: current.path }),
        message: t('log.dialog.delete_detail'),
        tone: 'danger',
        icon: 'trash',
        confirmLabel: t('log.dialog.delete_button'),
        confirmIcon: 'trash',
      });
      if (!confirmed) return false;
      try {
        await api.delete(path);
        notify('success', t('log.notify.deleted', { path: current.path }));
        return true;
      } catch (caught) {
        fail(caught);
        return false;
      }
    },
  };
}

/**
 * Lecture du fichier de l'écran, chargée à l'appel
 * @param id identifiant du fichier
 */
export function useLogViewer(id: string): LogViewer {
  const { api, t } = useAdminContext();
  const viewer = createLogViewer(id, { api, t, confirm: useConfirm().confirm });
  void viewer.load();
  return viewer;
}
