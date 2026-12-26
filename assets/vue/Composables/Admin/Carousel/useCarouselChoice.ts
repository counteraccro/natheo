/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Choix d'un carrousel existant : recherche par titre, description en une ligne, avertissement d'un carrousel absent
 * du site
 */
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { CAROUSEL_FORMATS } from '@/vue/Composables/Admin/Carousel/carouselFormats';
import type { AdminCarousel } from '@/ts/Admin/Api/AdminCarousel.type';
import type { ComboboxOption, ComboboxSearch } from '@/ts/Admin/Ui/Form/UiCombobox.type';

/** Adresse de la collection */
export const CAROUSEL_COLLECTION = '/admin/carousels';

/** Résumé d'un carrousel */
export type CarouselSummary = Pick<
  AdminCarousel,
  'id' | 'title' | 'disabled' | 'format' | 'imageCount' | 'visibleImageCount'
>;

export interface CarouselChoice {
  /** Format et nombre d'images */
  describe(carousel: Pick<CarouselSummary, 'format' | 'imageCount'>): string;
  /** Raison pour laquelle le site n'affiche pas le carrousel, null s'il est affiché */
  notice(carousel: Pick<CarouselSummary, 'disabled' | 'visibleImageCount'>): string | null;
  search: ComboboxSearch<number>;
  /** Résumé d'un résultat de la recherche */
  picked(option: ComboboxOption<number>): CarouselSummary | null;
}

export function useCarouselChoice(): CarouselChoice {
  const { api, t, translator } = useAdminContext();
  // Domaine absent des écrans des autres modules
  translator.loadDomain('carousel').catch(() => undefined);
  const found = new Map<number, AdminCarousel>();

  const describe: CarouselChoice['describe'] = ({ format, imageCount }) => {
    const label = CAROUSEL_FORMATS.find((item) => item.value === format)?.label;
    const count = t('carousel.choice.images', { count: imageCount });
    return label === undefined ? count : `${t(label)}, ${count}`;
  };

  return {
    describe,
    notice({ disabled, visibleImageCount }) {
      if (disabled) return t('carousel.choice.disabled_help');
      return visibleImageCount === 0 ? t('carousel.choice.empty_help') : null;
    },
    async search(term, signal) {
      const result = await api.getCollection<AdminCarousel>(
        CAROUSEL_COLLECTION,
        { search: term, itemsPerPage: 8 },
        { signal }
      );
      result.members.forEach((item) => found.set(item.id, item));
      return result.members.map((item) => ({
        value: item.id,
        label: item.title,
        description: describe(item),
        badge: item.disabled ? { label: t('carousel.choice.disabled'), tone: 'neutral' } : undefined,
      }));
    },
    picked({ value }) {
      const item = found.get(value);
      if (item === undefined) return null;
      const { id, title, disabled, format, imageCount, visibleImageCount } = item;
      return { id, title, disabled, format, imageCount, visibleImageCount };
    },
  };
}
