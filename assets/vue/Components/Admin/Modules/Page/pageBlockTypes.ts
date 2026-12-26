/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Types de blocs d'une page : libellé, icône, éditeur et opération d'un autre module sans laquelle le type est masqué
 */
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import type { IconName } from '@/ts/Global/Ui/UiIcon.type';
import type { ScreenComponent } from '@/ts/Admin/Screen/Screen.type';
import type { AdminPageBlockType } from '@/ts/Admin/Api/AdminPage.type';

export interface PageBlockType {
  type: AdminPageBlockType;
  /** Clé de traduction */
  label: string;
  icon: IconName;
  /** Éditeur du bloc, reçoit { block, readonly } */
  editor: ScreenComponent;
  /** Résumé dans le plan de la page, reçoit { block } */
  summary: ScreenComponent;
  /** Le texte change avec la langue affichée */
  translated: boolean;
  /** Opération sans laquelle un nouveau bloc de ce type ne peut pas être ajouté */
  operation?: string;
}

export const PAGE_BLOCK_TYPES: PageBlockType[] = [
  {
    type: 'text',
    label: t('page.block.type_text'),
    icon: 'align-left',
    editor: () => import('@admin/Modules/Page/Blocks/PageTextBlockEditor.vue'),
    summary: () => import('@admin/Modules/Page/Blocks/PageTextBlockSummary.vue'),
    translated: true,
  },
  {
    type: 'faq',
    label: t('page.block.type_faq'),
    icon: 'message',
    editor: () => import('@admin/Modules/Page/Blocks/PageFaqBlockEditor.vue'),
    summary: () => import('@admin/Modules/Page/Blocks/PageFaqBlockSummary.vue'),
    translated: false,
    operation: 'admin_faq_get_collection',
  },
  {
    type: 'carousel',
    label: t('page.block.type_carousel'),
    icon: 'carousel',
    editor: () => import('@admin/Modules/Page/Blocks/PageCarouselBlockEditor.vue'),
    summary: () => import('@admin/Modules/Page/Blocks/PageCarouselBlockSummary.vue'),
    translated: false,
    operation: 'admin_carousel_get_collection',
  },
  {
    type: 'listing',
    label: t('page.block.type_listing'),
    icon: 'list',
    editor: () => import('@admin/Modules/Page/Blocks/PageListingBlockEditor.vue'),
    summary: () => import('@admin/Modules/Page/Blocks/PageListingBlockSummary.vue'),
    translated: false,
  },
];

/**
 * Type d'un bloc, le texte pour un type inconnu
 * @param type
 */
export function pageBlockType(type: string): PageBlockType {
  return PAGE_BLOCK_TYPES.find((item) => item.type === type) ?? PAGE_BLOCK_TYPES[0];
}
