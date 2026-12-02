/**
 * @author Gourdon Aymeric
 * @version 1.0
 * État d'une page affiché par le module Menus : badge de statut et adresse sur le site
 */
import type { BadgeTone } from '@/ts/Admin/Ui/Display/UiBadge.type';
import type { Translator } from '@/vue/Composables/Admin/useTranslate';
import type { AdminPageStatus } from '@/ts/Admin/Api/AdminPage.type';

/**
 * Badge du statut d'une page : désactivée avant son statut, en ligne seulement publiée et active
 * @param t
 * @param page
 */
export function pageStatusBadge(
  t: Translator['t'],
  page: { status: AdminPageStatus; disabled: boolean }
): { label: string; tone: BadgeTone } {
  if (page.disabled) return { label: t('menu.page_status.disabled'), tone: 'warning' };
  if (page.status === 'draft') return { label: t('menu.page_status.draft'), tone: 'warning' };
  if (page.status === 'archived') return { label: t('menu.page_status.archived'), tone: 'neutral' };
  return { label: t('menu.page_status.publish'), tone: 'success' };
}

/**
 * Adresse de la page sur le site
 * @param locale
 * @param category slug de PageCategory
 * @param slug
 */
export const pagePath = (locale: string, category: string, slug: string): string => `/${locale}/${category}/${slug}`;
