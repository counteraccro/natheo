/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Statistiques du site : libellé, icône et entrée de menu de chaque statistique, nombre formaté selon la langue
 */
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import type { AdminSiteStatisticId } from '@/ts/Admin/Api/AdminDashboard.type';
import type { IconName } from '@/ts/Global/Ui/UiIcon.type';

export interface SiteStatisticView {
  label: string;
  icon: IconName;
  /** Entrée du menu ouverte par la tuile */
  menuItem: string;
  /** Une valeur non nulle demande une action */
  warning?: boolean;
}

export const SITE_STATISTICS: Record<AdminSiteStatisticId, SiteStatisticView> = {
  published_pages: { label: t('dashboard.site_statistics.published_pages'), icon: 'file', menuItem: 'page_index' },
  page_reads: { label: t('dashboard.site_statistics.page_reads'), icon: 'eye', menuItem: 'page_index' },
  validated_comments: {
    label: t('dashboard.site_statistics.validated_comments'),
    icon: 'check-circle',
    menuItem: 'comment_index',
  },
  pending_comments: {
    label: t('dashboard.site_statistics.pending_comments'),
    icon: 'clock',
    menuItem: 'comment_moderate',
    warning: true,
  },
  users: { label: t('dashboard.site_statistics.users'), icon: 'user', menuItem: 'user_index' },
};

/**
 * Nombre court (12,4 k), selon la langue de l'interface
 * @param value
 * @param locale
 */
export function compactNumber(value: number, locale: string): string {
  return new Intl.NumberFormat(locale, { notation: 'compact', maximumFractionDigits: 1 }).format(value);
}
