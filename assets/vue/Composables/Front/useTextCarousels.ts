/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Carrousels cités par un texte du site, associés à leur repère dans le HTML affiché
 */
import { shallowRef, watch, type Ref, type ShallowRef } from 'vue';
import type { CarouselContent } from '@/ts/Front/Api/PageContent.type';

export interface TextCarousel {
  /** Repère du texte, dans lequel le thème monte son carrousel */
  target: HTMLElement;
  content: CarouselContent;
}

/**
 * @param root élément qui affiche le texte
 * @param html texte affiché, relu quand il change
 * @param carousels carrousels donnés par l'API avec le texte
 */
export function useTextCarousels(
  root: Readonly<Ref<HTMLElement | null>>,
  html: () => string,
  carousels: () => CarouselContent[]
): ShallowRef<TextCarousel[]> {
  const found = shallowRef<TextCarousel[]>([]);
  watch(
    [root, html, carousels],
    () => {
      const targets = root.value?.querySelectorAll<HTMLElement>('[data-carousel-id]') ?? [];
      found.value = Array.from(targets).flatMap((target) => {
        const content = carousels().find((carousel) => String(carousel.id) === target.dataset.carouselId);
        return content === undefined ? [] : [{ target, content }];
      });
    },
    { flush: 'post', immediate: true }
  );
  return found;
}
