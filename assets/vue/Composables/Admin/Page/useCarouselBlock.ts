/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Carrousel affiché par un bloc de page : choix en cours et description en une ligne
 */
import { computed, type ComputedRef } from 'vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { CAROUSEL_FORMATS } from '@/vue/Composables/Admin/Carousel/carouselFormats';
import type { AdminPageBlock, AdminPageCarousel, AdminPageCarouselBlock } from '@/ts/Admin/Api/AdminPage.type';

export interface CarouselBlock {
  carousel: ComputedRef<AdminPageCarousel | null>;
  /** Format et nombre d'images */
  describe(carousel: Pick<AdminPageCarousel, 'format' | 'imageCount'>): string;
}

/**
 * @param block bloc de type carousel
 */
export function useCarouselBlock(block: () => AdminPageBlock): CarouselBlock {
  const { t, translator } = useAdminContext();
  // Le nom des formats appartient au domaine carousel, absent de l'écran des pages
  translator.loadDomain('carousel').catch(() => undefined);

  return {
    carousel: computed(() => (block().content as AdminPageCarouselBlock).carousel),
    describe({ format, imageCount }) {
      const label = CAROUSEL_FORMATS.find((item) => item.value === format)?.label;
      const count = t('page.block.carousel_images', { count: imageCount });
      return label === undefined ? count : `${t(label)}, ${count}`;
    },
  };
}
