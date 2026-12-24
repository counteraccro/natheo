/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Nombre de notifications non lues de l'utilisateur, donné par le démarrage puis relu après chaque écriture
 */
import { readonly, ref, type Ref } from 'vue';
import { onResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';

/** Collection des notifications, annoncée par les écrans qui les modifient */
export const NOTIFICATIONS_RESOURCE = '/admin/notifications';

export interface NotificationCount {
  unread: Readonly<Ref<number>>;
  /** Relit le nombre auprès de l'API */
  refresh(): Promise<void>;
}

/**
 * Crée le compteur
 * @param api
 * @param initial nombre donné par le démarrage
 * @param enabled notifications actives sur le site (notifications_enabled)
 */
export function createNotificationCount(
  api: Pick<ApiClient, 'getCollection'>,
  initial: number,
  enabled: boolean
): NotificationCount {
  const unread = ref(initial);
  let request = 0;

  const refresh = async (): Promise<void> => {
    if (!enabled) return;
    const current = ++request;
    try {
      const result = await api.getCollection(NOTIFICATIONS_RESOURCE, { read: 'false', itemsPerPage: 1 });
      if (current === request) unread.value = result.total;
    } catch {
      // Le nombre affiché reste le dernier connu
    }
  };

  onResourceChange(NOTIFICATIONS_RESOURCE, () => void refresh());
  return { unread: readonly(unread), refresh };
}
