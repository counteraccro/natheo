/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Carrousel du site : défilement du navigateur, image courante, déplacements et sources des images
 */
import { computed, onBeforeUnmount, ref, watch, type ComputedRef, type Ref } from 'vue';
import { useFrontContext } from '@/vue/Composables/Front/useFrontContext';
import type { CarouselContent, CarouselContentImage, CarouselFormat } from '@/ts/Front/Api/PageContent.type';

/** Côté maximal des versions réduites, en pixels, comme MediaImageProcessor */
const MEDIUM_SIZE = 1600;
const THUMBNAIL_SIZE = 480;

/** Écart toléré avec les bords de la liste, les positions étant arrondies par le navigateur */
const EDGE_TOLERANCE = 2;

/** Largeur affichée d'une image : celle de la mise en page quand le navigateur sait la lire, sinon une estimation */
const SIZES: Record<CarouselFormat, string> = {
  full_width: 'auto, (min-width: 1400px) 1400px, 100vw',
  thumbnails: 'auto, (min-width: 1400px) 1400px, 100vw',
  multiple: 'auto, (min-width: 1024px) 33vw, 100vw',
};

export interface CarouselTexts {
  previous: string;
  next: string;
  previousShort: string;
  nextShort: string;
  images: string;
  /** Bouton qui affiche l'image d'un rang */
  show(index: number): string;
  /** Bouton qui agrandit l'image d'un rang */
  enlarge(index: number): string;
  enlargeShort: string;
  close: string;
  /** Rang d'une image dans la liste */
  position(index: number): string;
}

export interface Carousel {
  total: ComputedRef<number>;
  /** Rang de l'image courante, à partir de 0 */
  index: Ref<number>;
  atStart: Ref<boolean>;
  atEnd: Ref<boolean>;
  /** Des images sont hors de la vue */
  scrollable: ComputedRef<boolean>;
  /** Position à annoncer après un déplacement demandé */
  announce: Ref<string>;
  texts: CarouselTexts;
  go(index: number): void;
  previous(): void;
  next(): void;
  onScroll(): void;
  onKeydown(event: KeyboardEvent): void;
}

export interface CarouselImageSource {
  src: string;
  srcset?: string;
  sizes?: string;
}

/**
 * Largeur d'une image réduite dans un carré
 * @param image
 * @param side côté du carré
 */
function reducedWidth({ width, height }: CarouselContentImage, side: number): number {
  return width === null || height === null ? 0 : Math.round(width * Math.min(1, side / Math.max(width, height)));
}

/**
 * Sources d'une image, la miniature n'étant proposée qu'avec des dimensions connues
 * @param image
 * @param format
 */
export function carouselImageSource(image: CarouselContentImage, format: CarouselFormat): CarouselImageSource {
  const src = image.mediumUrl ?? image.url;
  const width = image.mediumUrl === null ? (image.width ?? 0) : reducedWidth(image, MEDIUM_SIZE);
  const thumbnailWidth = reducedWidth(image, THUMBNAIL_SIZE);
  if (image.thumbnailUrl === null || thumbnailWidth === 0 || thumbnailWidth >= width) {
    return { src };
  }
  return { src, srcset: `${image.thumbnailUrl} ${thumbnailWidth}w, ${src} ${width}w`, sizes: SIZES[format] };
}

/**
 * @param track liste défilante, ses enfants directs étant les images
 * @param content carrousel affiché
 */
export function useCarousel(track: Readonly<Ref<HTMLElement | null>>, content: () => CarouselContent): Carousel {
  const { translate } = useFrontContext();
  const index = ref(0);
  const atStart = ref(true);
  const atEnd = ref(false);
  const announce = ref('');
  const total = computed(() => content().images.length);
  let moving = false;
  let timer: ReturnType<typeof setTimeout> | undefined;

  const texts: CarouselTexts = {
    previous: translate.carousel.previous,
    next: translate.carousel.next,
    previousShort: translate.carousel.previousShort,
    nextShort: translate.carousel.nextShort,
    images: translate.carousel.images,
    show: (rank) => translate.carousel.show.replace('{number}', String(rank + 1)),
    enlarge: (rank) => translate.carousel.enlarge.replace('{number}', String(rank + 1)),
    enlargeShort: translate.carousel.enlargeShort,
    close: translate.carousel.close,
    position: (rank) =>
      translate.carousel.position.replace('{number}', String(rank + 1)).replace('{total}', String(total.value)),
  };

  const slides = (): HTMLElement[] => Array.from(track.value?.children ?? []) as HTMLElement[];
  const leftOf = (slide: HTMLElement): number => slide.offsetLeft - (slides()[0]?.offsetLeft ?? 0);

  const measure = (): void => {
    const list = track.value;
    if (list === null) return;
    atStart.value = list.scrollLeft <= EDGE_TOLERANCE;
    atEnd.value = list.scrollLeft + list.clientWidth >= list.scrollWidth - EDGE_TOLERANCE;
    if (moving) return;
    const gaps = slides().map((slide) => Math.abs(leftOf(slide) - list.scrollLeft));
    index.value = Math.max(0, gaps.indexOf(Math.min(...gaps)));
  };

  /** Relit la position une fois le défilement arrêté */
  const settle = (delay: number): void => {
    clearTimeout(timer);
    timer = setTimeout(() => {
      moving = false;
      measure();
    }, delay);
  };

  const go = (rank: number): void => {
    const target = Math.min(Math.max(rank, 0), total.value - 1);
    const slide = slides()[target];
    if (slide === undefined) return;
    moving = true;
    index.value = target;
    announce.value = texts.position(target);
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    track.value?.scrollTo({ left: leftOf(slide), behavior: reduced ? 'instant' : 'smooth' });
    settle(600);
  };

  const previous = (): void => {
    if (!atStart.value) go(index.value - 1);
  };
  const next = (): void => {
    if (!atEnd.value) go(index.value + 1);
  };

  // La largeur des images suit celle du bloc : l'image courante reste en place
  const resize = new ResizeObserver(() => {
    const slide = slides()[index.value];
    if (slide !== undefined) track.value?.scrollTo({ left: leftOf(slide), behavior: 'instant' });
    measure();
  });
  watch(
    track,
    (list) => {
      resize.disconnect();
      if (list !== null) resize.observe(list);
    },
    { flush: 'post', immediate: true }
  );
  watch(content, measure, { flush: 'post' });
  onBeforeUnmount(() => {
    resize.disconnect();
    clearTimeout(timer);
  });

  return {
    total,
    index,
    atStart,
    atEnd,
    scrollable: computed(() => total.value > 1 && !(atStart.value && atEnd.value)),
    announce,
    texts,
    go,
    previous,
    next,
    onScroll(): void {
      measure();
      settle(120);
    },
    onKeydown(event: KeyboardEvent): void {
      if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
      const actions: Record<string, () => void> = {
        ArrowLeft: previous,
        ArrowRight: next,
        Home: () => go(0),
        End: () => go(total.value - 1),
      };
      const action = actions[event.key];
      if (action === undefined) return;
      event.preventDefault();
      action();
    },
  };
}
