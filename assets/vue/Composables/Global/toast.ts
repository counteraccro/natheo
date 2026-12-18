/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Notifications du back-office : état partagé par toute la page, affiché par UiToastRegion
 */
import { reactive } from 'vue';
import type { NotificationItem, NotificationType } from '@/ts/Toast/Toast.type';

const NOTIFICATION_DURATION = 5000;
let lastNotificationId = 0;

export const notificationState = reactive<{ items: NotificationItem[] }>({ items: [] });

/**
 * Ajoute une notification, la plus récente en tête
 * @param type variante
 * @param title titre
 * @param text texte facultatif
 * @param duration durée d'affichage
 * @returns identifiant de la notification
 */
export const notify = (
  type: NotificationType,
  title: string,
  text?: string,
  duration: number = NOTIFICATION_DURATION
): number => {
  const id = ++lastNotificationId;
  notificationState.items.unshift({ id, type, title, text, duration });
  return id;
};

/**
 * Retire une notification
 * @param id identifiant de la notification
 */
export const dismissNotification = (id: number): void => {
  const index = notificationState.items.findIndex((item) => item.id === id);
  if (index !== -1) {
    notificationState.items.splice(index, 1);
  }
};
