/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Image d'un carrousel agrandie par-dessus la page, dans une fenêtre modale du navigateur
 */
import { computed, onBeforeUnmount, ref, type ComputedRef, type Ref } from 'vue';
import type { CarouselContent, CarouselContentImage } from '@/ts/Front/Api/PageContent.type';

export interface CarouselViewer {
  /** Rang de l'image agrandie, null quand la fenêtre est fermée */
  index: Ref<number | null>;
  image: ComputedRef<CarouselContentImage | null>;
  atStart: ComputedRef<boolean>;
  atEnd: ComputedRef<boolean>;
  open(index: number): void;
  close(): void;
  previous(): void;
  next(): void;
  onClose(): void;
  onKeydown(event: KeyboardEvent): void;
}

/**
 * @param dialog fenêtre modale, dont la touche Échap et le retour du focus sont gérés par le navigateur
 * @param content carrousel affiché
 */
export function useCarouselViewer(
  dialog: Readonly<Ref<HTMLDialogElement | null>>,
  content: () => CarouselContent
): CarouselViewer {
  const index = ref<number | null>(null);
  const last = computed(() => content().images.length - 1);
  const atStart = computed(() => index.value === 0);
  const atEnd = computed(() => index.value === last.value);

  const lockScroll = (locked: boolean): void => {
    document.documentElement.style.overflow = locked ? 'hidden' : '';
  };
  const show = (rank: number): void => {
    if (index.value !== null) index.value = Math.min(Math.max(rank, 0), last.value);
  };
  const previous = (): void => show((index.value ?? 0) - 1);
  const next = (): void => show((index.value ?? 0) + 1);
  const onClose = (): void => {
    if (index.value === null) return;
    index.value = null;
    lockScroll(false);
  };
  onBeforeUnmount(onClose);

  return {
    index,
    image: computed(() => (index.value === null ? null : (content().images[index.value] ?? null))),
    atStart,
    atEnd,
    open(rank: number): void {
      index.value = rank;
      lockScroll(true);
      dialog.value?.showModal();
    },
    close: () => dialog.value?.close(),
    previous,
    next,
    onClose,
    onKeydown(event: KeyboardEvent): void {
      if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
      const actions: Record<string, () => void> = {
        ArrowLeft: previous,
        ArrowRight: next,
        Home: () => show(0),
        End: () => show(last.value),
      };
      const action = actions[event.key];
      if (action === undefined) return;
      event.preventDefault();
      action();
    },
  };
}
