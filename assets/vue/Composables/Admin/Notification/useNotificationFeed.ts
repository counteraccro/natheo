/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fil des notifications de l'utilisateur : filtre « non lues » gardé dans l'adresse, chargement par pages, sélection,
 * lecture, suppression et ouverture du lien ; chaque écriture relit le nombre de non lues
 */
import { computed, ref, shallowRef, watch, type ComputedRef, type Ref, type ShallowRef } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { notify } from '@/vue/Composables/Global/toast';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useConfirm } from '@/vue/Composables/Admin/useConfirm';
import { notifyResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';
import { NOTIFICATIONS_RESOURCE } from '@/vue/Composables/Admin/Layout/notificationCount';
import { groupByDay, type NotificationDayGroup } from '@/vue/Composables/Admin/Notification/notificationDays';
import type { AdminNotification, AdminNotificationReading } from '@/ts/Admin/Api/AdminNotification.type';

/** Notifications lues par requête */
export const NOTIFICATION_PAGE_SIZE = 30;

/** Écran ouvert par le lien d'une notification, par module */
const LINK_ROUTES: Record<string, string> = { comment: 'comment_edit', page: 'page_edit' };

export interface NotificationFeed {
  /** Seulement les non lues */
  unreadOnly: ComputedRef<boolean>;
  items: ShallowRef<AdminNotification[]>;
  groups: ComputedRef<NotificationDayGroup[]>;
  unread: Readonly<Ref<number>>;
  /** Toutes les notifications, lues ou non */
  total: Ref<number>;
  hasMore: ComputedRef<boolean>;
  loading: Ref<boolean>;
  /** Jours avant suppression d'une notification lue, 0 sans purge */
  purgeDays: number;
  selected: Ref<number[]>;
  setUnreadOnly(value: boolean): Promise<void>;
  loadMore(): Promise<void>;
  toggleSelected(id: number): void;
  /** Vrai si toutes les notifications ont été modifiées */
  setRead(ids: number[], read: boolean): Promise<boolean>;
  /** Vrai si toutes les notifications ont été supprimées */
  remove(ids: number[]): Promise<boolean>;
  readAll(): Promise<void>;
  /** Marque lue sans message, à l'ouverture dans un volet ; vrai si elle est lue */
  open(notification: AdminNotification): Promise<boolean>;
  /** Marque lue puis ouvre l'élément ou le fichier lié */
  follow(notification: AdminNotification): Promise<void>;
}

/**
 * Fil de l'écran
 */
export function useNotificationFeed(): NotificationFeed {
  const { api, t, bootstrap, notifications } = useAdminContext();
  const { confirm } = useConfirm();
  const route = useRoute();
  const router = useRouter();

  const unreadOnly = computed(() => route.query.read === 'false');
  const items = shallowRef<AdminNotification[]>([]);
  const listTotal = ref(0);
  const total = ref(0);
  const page = ref(1);
  const loading = ref(false);
  const selected = ref<number[]>([]);
  let request = 0;

  const fail = (caught: unknown): void => {
    const error = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);
    notify('danger', error.title, error.detail ?? undefined);
  };

  /** Faux si la requête a échoué */
  const load = async (append = false): Promise<boolean> => {
    const current = ++request;
    loading.value = true;
    try {
      const [list, all] = await Promise.all([
        api.getCollection<AdminNotification>(NOTIFICATIONS_RESOURCE, {
          page: page.value,
          itemsPerPage: NOTIFICATION_PAGE_SIZE,
          ...(unreadOnly.value ? { read: 'false' } : {}),
        }),
        unreadOnly.value ? api.getCollection(NOTIFICATIONS_RESOURCE, { itemsPerPage: 1 }) : null,
      ]);
      if (current !== request) return true;
      items.value = append ? [...items.value, ...list.members] : list.members;
      listTotal.value = list.total;
      total.value = all?.total ?? list.total;
      return true;
    } catch (caught) {
      if (current === request) fail(caught);
      return false;
    } finally {
      if (current === request) loading.value = false;
    }
  };

  /** Relit les pages déjà affichées et le nombre de non lues */
  const reload = async (): Promise<void> => {
    const pages = page.value;
    page.value = 1;
    await load();
    for (let next = 2; next <= pages && items.value.length < listTotal.value; next++) {
      page.value = next;
      await load(true);
    }
    selected.value = selected.value.filter((id) => items.value.some((item) => item.id === id));
    notifyResourceChange(NOTIFICATIONS_RESOURCE);
  };

  watch(
    unreadOnly,
    () => {
      page.value = 1;
      selected.value = [];
      void load();
    },
    { immediate: true }
  );

  /** Nombre de notifications modifiées, null si une requête a échoué */
  const setRead = async (ids: number[], read: boolean): Promise<number | null> => {
    const targets = ids.filter((id) => items.value.find((item) => item.id === id)?.read !== read);
    const results = await Promise.allSettled(
      targets.map((id) => api.patch(`${NOTIFICATIONS_RESOURCE}/${id}`, { read }))
    );
    const failure = results.find((result) => result.status === 'rejected');
    if (failure) fail(failure.reason);
    await reload();
    return failure ? null : targets.length;
  };

  return {
    unreadOnly,
    items,
    groups: computed(() => groupByDay(items.value)),
    unread: notifications.unread,
    total,
    hasMore: computed(() => items.value.length < listTotal.value),
    loading,
    purgeDays: bootstrap.notifications.purgeDays,
    selected,
    async setUnreadOnly(value: boolean): Promise<void> {
      await router.replace({ query: value ? { read: 'false' } : {} });
    },
    async loadMore(): Promise<void> {
      page.value++;
      if (!(await load(true))) page.value--;
    },
    toggleSelected(id: number): void {
      selected.value = selected.value.includes(id)
        ? selected.value.filter((candidate) => candidate !== id)
        : [...selected.value, id];
    },
    async setRead(ids: number[], read: boolean): Promise<boolean> {
      const count = await setRead(ids, read);
      if (count === null) return false;
      selected.value = selected.value.filter((id) => !ids.includes(id));
      if (count > 0) {
        notify(
          'success',
          read ? t('notification.screen.marked_read', { count }) : t('notification.screen.marked_unread', { count })
        );
      }
      return true;
    },
    async remove(ids: number[]): Promise<boolean> {
      const unread = items.value.filter((item) => ids.includes(item.id) && !item.read).length;
      const ok = await confirm({
        title: t('notification.screen.delete_title', { count: ids.length }),
        message: unread
          ? t('notification.screen.delete_text_unread', { unread })
          : t('notification.screen.delete_text'),
        tone: 'danger',
        icon: 'trash',
        confirmLabel: t('notification.screen.delete'),
        confirmIcon: 'trash',
      });
      if (!ok) return false;
      const results = await Promise.allSettled(ids.map((id) => api.delete(`${NOTIFICATIONS_RESOURCE}/${id}`)));
      const failure = results.find((result) => result.status === 'rejected');
      if (failure) {
        fail(failure.reason);
      } else {
        notify('success', t('notification.screen.deleted', { count: ids.length }));
      }
      selected.value = selected.value.filter((id) => !ids.includes(id));
      await reload();
      return !failure;
    },
    async readAll(): Promise<void> {
      try {
        const result = await api.post<AdminNotificationReading>('/admin/notification_readings', {});
        notify('success', t('notification.screen.read_all_done', { count: result.updated }));
      } catch (caught) {
        fail(caught);
      }
      await reload();
    },
    async open(notification: AdminNotification): Promise<boolean> {
      return notification.read || (await setRead([notification.id], true)) !== null;
    },
    async follow(notification: AdminNotification): Promise<void> {
      const link = notification.link;
      if (link === null) return;
      if (!notification.read) await setRead([notification.id], true);
      const name = link.module !== null ? LINK_ROUTES[link.module] : undefined;
      if (name !== undefined && link.id !== null && router.hasRoute(name)) {
        await router.push({ name, params: { id: link.id } });
      } else if (link.href !== null) {
        window.location.assign(link.href);
      }
    },
  };
}
