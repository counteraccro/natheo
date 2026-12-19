/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Premiers éléments d'une collection lus par un bloc du tableau de bord, relus après une écriture de la ressource
 */
import { onBeforeUnmount, ref, shallowRef, type Ref, type ShallowRef } from 'vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { onResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';
import type { ApiQuery } from '@/vue/Composables/Global/Api/ApiClient';

/** Lignes d'un bloc */
export const DASHBOARD_ROWS = 5;

export interface DashboardCollection<T> {
  /** null avant la première réponse */
  items: ShallowRef<T[] | null>;
  total: Ref<number>;
  load(): Promise<void>;
}

/**
 * Lit la collection au montage du bloc
 * @param resource chemin de la collection (/admin/pages)
 * @param query filtres et tri
 */
export function useDashboardCollection<T>(resource: string, query: ApiQuery = {}): DashboardCollection<T> {
  const { api } = useAdminContext();
  const items = shallowRef<T[] | null>(null);
  const total = ref(0);
  let request = 0;

  const load = async (): Promise<void> => {
    const current = ++request;
    try {
      const result = await api.getCollection<T>(resource, { itemsPerPage: DASHBOARD_ROWS, ...query });
      if (current !== request) return;
      items.value = result.members;
      total.value = result.total;
    } catch {
      if (current === request) items.value ??= [];
    }
  };

  onBeforeUnmount(onResourceChange(resource, () => void load()));
  void load();
  return { items, total, load };
}
