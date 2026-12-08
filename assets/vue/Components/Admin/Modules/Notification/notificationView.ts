/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Présentation d'une notification : icône et libellé de sa catégorie, teinte et libellé de son niveau, libellé de son lien
 */
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import type {
  AdminNotificationCategory,
  AdminNotificationLevel,
  AdminNotificationLink,
} from '@/ts/Admin/Api/AdminNotification.type';
import type { IconName } from '@/ts/Global/Ui/UiIcon.type';

export const NOTIFICATION_CATEGORIES: Record<AdminNotificationCategory, { icon: IconName; label: string }> = {
  comment: { icon: 'message', label: t('notification.screen.category_comment') },
  page: { icon: 'file', label: t('notification.screen.category_page') },
  sql: { icon: 'database', label: t('notification.screen.category_sql') },
  admin: { icon: 'user', label: t('notification.screen.category_admin') },
};

export const NOTIFICATION_LEVELS: Record<AdminNotificationLevel, { tone: string; label: string }> = {
  info: { tone: '', label: t('notification.screen.level_info') },
  warning: { tone: 'bg-warning-soft text-warning', label: t('notification.screen.level_warning') },
  alert: { tone: 'bg-danger-soft text-danger', label: t('notification.screen.level_alert') },
};

/**
 * Libellé et icône du lien d'une notification
 * @param link
 */
export function notificationLink(link: AdminNotificationLink): { label: string; icon: IconName } {
  if (link.module === 'comment') return { label: t('notification.screen.link_comment'), icon: 'chevron-right' };
  if (link.module === 'page') return { label: t('notification.screen.link_page'), icon: 'chevron-right' };
  return { label: t('notification.screen.link_file'), icon: 'download' };
}
