/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fil des notifications classé par jour : aujourd'hui, hier, 7 derniers jours, plus ancien ; heure pour les deux
 * premiers, date courte au-delà
 */
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import type { AdminNotification } from '@/ts/Admin/Api/AdminNotification.type';

export type NotificationDay = 'today' | 'yesterday' | 'week' | 'older';

export const NOTIFICATION_DAYS: Record<NotificationDay, string> = {
  today: t('notification.screen.day_today'),
  yesterday: t('notification.screen.day_yesterday'),
  week: t('notification.screen.day_week'),
  older: t('notification.screen.day_older'),
};

export interface NotificationDayGroup {
  day: NotificationDay;
  items: AdminNotification[];
}

const DAY = 86_400_000;

/**
 * Jours entiers entre la date et aujourd'hui, en heure locale
 * @param iso
 * @param now
 */
function daysAgo(iso: string | null, now: Date): number {
  if (!iso) return Number.POSITIVE_INFINITY;
  const date = new Date(iso);
  const start = (value: Date) => new Date(value.getFullYear(), value.getMonth(), value.getDate()).getTime();
  return Math.round((start(now) - start(date)) / DAY);
}

/**
 * Jour d'une notification
 * @param iso
 * @param now
 */
export function notificationDay(iso: string | null, now: Date = new Date()): NotificationDay {
  const days = daysAgo(iso, now);
  if (days <= 0) return 'today';
  if (days === 1) return 'yesterday';
  return days < 7 ? 'week' : 'older';
}

/**
 * Notifications regroupées par jour, dans leur ordre, groupes vides retirés
 * @param items
 * @param now
 */
export function groupByDay(items: AdminNotification[], now: Date = new Date()): NotificationDayGroup[] {
  const order: NotificationDay[] = ['today', 'yesterday', 'week', 'older'];
  return order
    .map((day) => ({ day, items: items.filter((item) => notificationDay(item.createdAt, now) === day) }))
    .filter((group) => group.items.length > 0);
}

/**
 * Heure d'une notification d'aujourd'hui ou d'hier, date courte sinon
 * @param iso
 * @param locale
 * @param now
 */
export function notificationTime(iso: string | null, locale: string, now: Date = new Date()): string {
  if (!iso) return '';
  const recent = daysAgo(iso, now) < 2;
  const options: Intl.DateTimeFormatOptions = recent
    ? { hour: '2-digit', minute: '2-digit' }
    : { day: 'numeric', month: 'short' };
  return new Intl.DateTimeFormat(locale, options).format(new Date(iso));
}
