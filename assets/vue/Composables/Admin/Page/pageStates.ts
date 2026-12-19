/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Statuts, catégories et mises en page d'une page : libellé, ton, icône, emplacements
 */
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import type { IconName } from '@/ts/Global/Ui/UiIcon.type';
import type { BadgeTone } from '@/ts/Admin/Ui/Display/UiBadge.type';
import type { AdminPageRender, AdminPageStatus } from '@/ts/Admin/Api/AdminPage.type';

export interface PageStatusDefinition {
  value: AdminPageStatus;
  /** Clé de traduction */
  label: string;
  tone: BadgeTone;
  icon: IconName;
}

export interface PageCategoryDefinition {
  /** Slug de PageCategory */
  value: string;
  /** Clé de traduction */
  label: string;
}

export interface PageRenderDefinition {
  value: AdminPageRender;
  /** Clé de traduction */
  label: string;
  /** Emplacements par rangée, numérotés de 1 au nombre donné par PageRender::getBlockCount() */
  rows: number[][];
}

/** Statuts dans l'ordre de PageStatus */
export const PAGE_STATUSES: PageStatusDefinition[] = [
  { value: 'publish', label: t('page.state.publish'), tone: 'success', icon: 'globe' },
  { value: 'draft', label: t('page.state.draft'), tone: 'neutral', icon: 'edit' },
  { value: 'archived', label: t('page.state.archived'), tone: 'neutral', icon: 'archive' },
];

/** États de validation filtrés par la liste */
export const PAGE_VALIDATION_FILTERS = [
  { value: 'pending', label: t('page.state.pending') },
  { value: 'refused', label: t('page.state.refused') },
];

/** Catégories dans l'ordre de PageCategory */
export const PAGE_CATEGORIES: PageCategoryDefinition[] = [
  { value: 'page', label: t('page.categories.page') },
  { value: 'article', label: t('page.categories.article') },
  { value: 'projet', label: t('page.categories.projet') },
  { value: 'blog', label: t('page.categories.blog') },
  { value: 'evenement', label: t('page.categories.evenement') },
  { value: 'news', label: t('page.categories.news') },
  { value: 'evolution', label: t('page.categories.evolution') },
  { value: 'documentation', label: t('page.categories.documentation') },
  { value: 'faq', label: t('page.categories.faq') },
];

/** Mises en page dans l'ordre de PageRender */
export const PAGE_RENDERS: PageRenderDefinition[] = [
  { value: 'one_block', label: t('page.layout.one_block'), rows: [[1]] },
  { value: 'two_block', label: t('page.layout.two_block'), rows: [[1, 2]] },
  { value: 'three_block', label: t('page.layout.three_block'), rows: [[1, 2, 3]] },
  { value: 'two_block_bottom', label: t('page.layout.two_block_bottom'), rows: [[1], [2]] },
  { value: 'three_block_bottom', label: t('page.layout.three_block_bottom'), rows: [[1], [2], [3]] },
  { value: 'one_two_block', label: t('page.layout.one_two_block'), rows: [[1], [2, 3]] },
  { value: 'two_one_block', label: t('page.layout.two_one_block'), rows: [[1, 2], [3]] },
  {
    value: 'two_two_block',
    label: t('page.layout.two_two_block'),
    rows: [
      [1, 2],
      [3, 4],
    ],
  },
];

/**
 * Statut d'un slug, le brouillon pour un slug inconnu
 * @param slug
 */
export function pageStatus(slug: string): PageStatusDefinition {
  return PAGE_STATUSES.find((status) => status.value === slug) ?? PAGE_STATUSES[1];
}

/**
 * Clé du libellé d'une catégorie, celle de la page pour un slug inconnu
 * @param slug
 */
export function pageCategoryLabel(slug: string): string {
  return (PAGE_CATEGORIES.find((category) => category.value === slug) ?? PAGE_CATEGORIES[0]).label;
}

/**
 * Mise en page d'un slug, celle d'un bloc pour un slug inconnu
 * @param slug
 */
export function pageRender(slug: string): PageRenderDefinition {
  return PAGE_RENDERS.find((render) => render.value === slug) ?? PAGE_RENDERS[0];
}

/**
 * Nombre d'emplacements d'une mise en page
 * @param slug
 */
export function pageSlotCount(slug: string): number {
  return pageRender(slug).rows.flat().length;
}
