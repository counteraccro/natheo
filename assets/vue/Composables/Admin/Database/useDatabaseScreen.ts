/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écran Base de données : tables avec la table ouverte lue dans l'adresse (?table=), sauvegardes avec la
 * sauvegarde mise en avant (?backup=, lien de la notification de fin), création, téléchargement et suppression
 */
import { computed, ref, shallowRef, watch, type ComputedRef, type Ref, type ShallowRef } from 'vue';
import { useRoute, useRouter, type RouteLocationNormalizedLoaded, type Router } from 'vue-router';
import { notify } from '@/vue/Composables/Global/toast';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { saveBlob } from '@/vue/Composables/Global/Api/saveBlob';
import { violationsFrom } from '@/vue/Composables/Admin/Ui/useFormErrors';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useCan } from '@/vue/Composables/Admin/useCan';
import { useConfirm, type ConfirmRequest } from '@/vue/Composables/Admin/useConfirm';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { ApiViolation } from '@/ts/Admin/Ui/Form/UiForm.type';
import type { Translator } from '@/vue/Composables/Admin/useTranslate';
import type {
  AdminDatabaseBackup,
  AdminDatabaseBackupContent,
  AdminDatabaseTable,
  AdminDatabaseTableDetail,
} from '@/ts/Admin/Api/AdminDatabase.type';

export type DatabaseTab = 'tables' | 'backups';

/** Corps de POST /admin/database_backups */
export interface DatabaseBackupRequest {
  /** Vide pour toutes les tables */
  tables: string[];
  content: AdminDatabaseBackupContent;
  name: string;
}

export interface DatabaseScreenDeps {
  api: ApiClient;
  t: Translator['t'];
  route: Pick<RouteLocationNormalizedLoaded, 'query'>;
  router: Pick<Router, 'replace' | 'push'>;
  confirm: (request: ConfirmRequest) => Promise<boolean>;
  canOperation: (operation: string) => boolean;
  /** Enregistre un fichier reçu, remplacé dans les tests */
  save?: (blob: Blob, filename: string) => void;
}

/** Actions permises par les modules visibles */
export interface DatabaseRights {
  detail: boolean;
  backups: boolean;
  create: boolean;
  download: boolean;
  remove: boolean;
}

export interface DatabaseScreen {
  rights: DatabaseRights;
  tables: ShallowRef<AdminDatabaseTable[]>;
  loadingTables: Ref<boolean>;
  term: Ref<string>;
  visibleTables: ComputedRef<AdminDatabaseTable[]>;
  totals: ComputedRef<{ rows: number; size: number }>;
  /** Table ouverte, null sans table */
  selected: ComputedRef<string | null>;
  detail: ShallowRef<AdminDatabaseTableDetail | null>;
  loadingDetail: Ref<boolean>;
  backups: ShallowRef<AdminDatabaseBackup[]>;
  loadingBackups: Ref<boolean>;
  /** Sauvegarde mise en avant */
  highlight: ComputedRef<string | null>;
  load(): Promise<void>;
  loadBackups(): Promise<void>;
  select(name: string | null): Promise<void>;
  selectBackup(id: string | null): Promise<void>;
  download(id: string): Promise<void>;
  remove(id: string): Promise<boolean>;
  /** Lance une sauvegarde ; renvoie les violations d'un refus, [] si elle est lancée, null après une autre erreur */
  create(request: DatabaseBackupRequest): Promise<ApiViolation[] | null>;
}

/**
 * Crée l'état de l'écran
 * @param deps
 */
export function createDatabaseScreen(deps: DatabaseScreenDeps): DatabaseScreen {
  const { api, t, route, router, confirm, canOperation } = deps;
  const rights: DatabaseRights = {
    detail: canOperation('admin_database_table_get'),
    backups: canOperation('admin_database_backup_get_collection'),
    create: canOperation('admin_database_backup_post'),
    download: canOperation('admin_database_backup_content_get'),
    remove: canOperation('admin_database_backup_delete'),
  };
  const tables = shallowRef<AdminDatabaseTable[]>([]);
  const loadingTables = ref(false);
  const term = ref('');
  const detail = shallowRef<AdminDatabaseTableDetail | null>(null);
  const loadingDetail = ref(false);
  const backups = shallowRef<AdminDatabaseBackup[]>([]);
  const loadingBackups = ref(false);

  const queryValue = (name: string): string | null =>
    typeof route.query[name] === 'string' && route.query[name] !== '' ? (route.query[name] as string) : null;
  const selected = computed(() => queryValue('table'));
  const highlight = computed(() => queryValue('backup'));

  const fail = (caught: unknown): ApiError => {
    const error = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);
    notify('danger', error.title, error.detail ?? undefined);
    return error;
  };
  const backupPath = (id: string): string => '/admin/database_backups/' + encodeURIComponent(id);

  const loadBackups = async (): Promise<void> => {
    if (!rights.backups) return;
    loadingBackups.value = true;
    try {
      backups.value = (await api.getCollection<AdminDatabaseBackup>('/admin/database_backups')).members;
    } catch (caught) {
      fail(caught);
    } finally {
      loadingBackups.value = false;
    }
  };

  watch(
    selected,
    async (name) => {
      detail.value = null;
      if (name === null || !rights.detail) return;
      loadingDetail.value = true;
      try {
        const read = await api.get<AdminDatabaseTableDetail>('/admin/database_tables/' + encodeURIComponent(name));
        if (selected.value === name) detail.value = read;
      } catch (caught) {
        fail(caught);
      } finally {
        loadingDetail.value = false;
      }
    },
    { immediate: true }
  );

  return {
    rights,
    tables,
    loadingTables,
    term,
    visibleTables: computed(() => {
      const needle = term.value.trim().toLowerCase();
      return needle === '' ? tables.value : tables.value.filter((table) => table.name.toLowerCase().includes(needle));
    }),
    totals: computed(() => ({
      rows: tables.value.reduce((sum, table) => sum + table.rowCount, 0),
      size: tables.value.reduce((sum, table) => sum + table.size, 0),
    })),
    selected,
    detail,
    loadingDetail,
    backups,
    loadingBackups,
    highlight,
    async load(): Promise<void> {
      loadingTables.value = true;
      const reading = loadBackups();
      try {
        tables.value = (await api.getCollection<AdminDatabaseTable>('/admin/database_tables')).members;
      } catch (caught) {
        fail(caught);
      } finally {
        loadingTables.value = false;
      }
      await reading;
    },
    loadBackups,
    async select(name: string | null): Promise<void> {
      await router.replace({ query: { ...route.query, table: name ?? undefined } });
    },
    async selectBackup(id: string | null): Promise<void> {
      await router.replace({ query: { ...route.query, backup: id ?? undefined } });
    },
    async download(id: string): Promise<void> {
      try {
        const received = await api.getFile(backupPath(id) + '/content');
        (deps.save ?? saveBlob)(received.blob, received.filename ?? id);
      } catch (caught) {
        fail(caught);
      }
    },
    async remove(id: string): Promise<boolean> {
      const confirmed = await confirm({
        title: t('database_manager.dialog.confirm_delete', { name: id }),
        message: t('database_manager.dialog.delete_detail'),
        tone: 'danger',
        icon: 'trash',
        confirmIcon: 'trash',
      });
      if (!confirmed) return false;
      try {
        await api.delete(backupPath(id));
        notify('success', t('database_manager.notify.deleted', { name: id }));
        await loadBackups();
        if (highlight.value === id) await router.replace({ query: { ...route.query, backup: undefined } });
        return true;
      } catch (caught) {
        fail(caught);
        await loadBackups();
        return false;
      }
    },
    async create(request: DatabaseBackupRequest): Promise<ApiViolation[] | null> {
      try {
        await api.post('/admin/database_backups', {
          tables: request.tables,
          content: request.content,
          name: request.name.trim() === '' ? null : request.name.trim(),
        });
        notify(
          'success',
          t('database_manager.notify.backup_started'),
          t('database_manager.notify.backup_started_text')
        );
        return [];
      } catch (caught) {
        const error = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);
        if (error.status === 422) return violationsFrom(error.body);
        fail(error);
        return null;
      }
    },
  };
}

/**
 * Écran de la route courante, tables et sauvegardes chargées à l'appel
 */
export function useDatabaseScreen(): DatabaseScreen {
  const { api, t } = useAdminContext();
  const screen = createDatabaseScreen({
    api,
    t,
    route: useRoute(),
    router: useRouter(),
    confirm: useConfirm().confirm,
    canOperation: useCan().canOperation,
  });
  void screen.load();
  return screen;
}
