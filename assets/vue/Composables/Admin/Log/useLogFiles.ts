/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fichiers de log : liste lue une fois, filtres par environnement, canal et date, groupes par jour
 */
import { computed, reactive, ref, shallowRef, type ComputedRef, type Ref, type ShallowRef } from 'vue';
import { notify } from '@/vue/Composables/Global/toast';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { dayOf } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminLogFile } from '@/ts/Admin/Api/AdminLog.type';

export type LogPeriod = 'all' | 'today' | 'yesterday' | 'date';

export interface LogFileFilters {
  /** Environnement, vide pour tous */
  environment: string;
  /** Canal, vide pour tous */
  channel: string;
  period: LogPeriod;
  /** Jour AAAA-MM-JJ de la période date */
  date: string;
}

export interface LogFileGroup {
  /** Jour AAAA-MM-JJ, null pour les fichiers sans date */
  date: string | null;
  files: AdminLogFile[];
}

export interface LogFiles {
  files: ShallowRef<AdminLogFile[]>;
  loading: Ref<boolean>;
  filters: LogFileFilters;
  /** Jour AAAA-MM-JJ d'aujourd'hui */
  today: string;
  /** Jour AAAA-MM-JJ d'hier */
  yesterday: string;
  /** Environnements présents, par ordre alphabétique */
  environments: ComputedRef<string[]>;
  /** Nombre de fichiers par environnement, '' pour tous */
  countOf(environment: string): number;
  /** Fichiers retenus par les filtres, dans l'ordre de l'API */
  visible: ComputedRef<AdminLogFile[]>;
  groups: ComputedRef<LogFileGroup[]>;
  load(): Promise<void>;
}

/**
 * Crée l'état de la liste des fichiers
 * @param api client de l'API
 * @param now date du jour, remplacée dans les tests
 */
export function createLogFiles(api: ApiClient, now: () => Date = () => new Date()): LogFiles {
  const files = shallowRef<AdminLogFile[]>([]);
  const loading = ref(false);
  const filters = reactive<LogFileFilters>({ environment: '', channel: '', period: 'all', date: '' });

  const today = dayOf(now());
  const yesterday = dayOf(now(), -1);

  const day = computed((): string | null => {
    if (filters.period === 'today') return today;
    if (filters.period === 'yesterday') return yesterday;
    return filters.period === 'date' && filters.date !== '' ? filters.date : null;
  });
  const environments = computed(() =>
    [...new Set(files.value.map((file) => file.environment).filter((value): value is string => value !== null))].sort()
  );
  const visible = computed(() =>
    files.value.filter(
      (file) =>
        (filters.environment === '' || file.environment === filters.environment) &&
        (filters.channel === '' || file.channel === filters.channel) &&
        (day.value === null || file.date === day.value)
    )
  );
  const groups = computed(() =>
    visible.value.reduce<LogFileGroup[]>((list, file) => {
      const last = list[list.length - 1];
      if (last && last.date === file.date) last.files.push(file);
      else list.push({ date: file.date, files: [file] });
      return list;
    }, [])
  );

  return {
    files,
    loading,
    filters,
    today,
    yesterday,
    environments,
    countOf: (environment) =>
      files.value.filter((file) => environment === '' || file.environment === environment).length,
    visible,
    groups,
    async load(): Promise<void> {
      loading.value = true;
      try {
        files.value = (await api.getCollection<AdminLogFile>('/admin/log_files')).members;
      } catch (caught) {
        const error = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);
        notify('danger', error.title, error.detail ?? undefined);
      } finally {
        loading.value = false;
      }
    },
  };
}

/**
 * Liste des fichiers de l'écran, chargée à l'appel
 */
export function useLogFiles(): LogFiles {
  const state = createLogFiles(useAdminContext().api);
  void state.load();
  return state;
}
