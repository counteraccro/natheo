<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Image du carrousel agrandie par-dessus la page, sur fond nuit
 */
import { useTemplateRef } from 'vue';
import UiIcon from '@/vue/Components/Global/Ui/UiIcon.vue';
import { CAROUSEL_BUTTON } from '@/vue/Components/Front/NatheoHorizon/Block/carouselButton';
import { useCarouselViewer } from '@/vue/Composables/Front/useCarouselViewer';
import type { CarouselTexts } from '@/vue/Composables/Front/useCarousel';
import type { CarouselContent } from '@/ts/Front/Api/PageContent.type';

const props = defineProps<{ content: CarouselContent; texts: CarouselTexts }>();
const dialog = useTemplateRef<HTMLDialogElement>('dialog');
const { index, image, atStart, atEnd, open, close, previous, next, onClose, onKeydown } = useCarouselViewer(
  dialog,
  () => props.content
);
defineExpose({ open });
</script>

<template>
  <dialog
    ref="dialog"
    :aria-label="content.title"
    class="fixed inset-0 m-0 size-full max-h-none min-h-[var(--carousel-viewer-min-h,0px)] max-w-none flex-col gap-4 p-4 open:flex md:p-6 bg-night text-on-night [--focus:var(--focus-on-night)]"
    @click.self="close"
    @close="onClose"
    @keydown="onKeydown"
  >
    <template v-if="image && index !== null">
      <div class="flex items-center justify-between gap-4">
        <span class="text-[0.95rem] text-on-night-muted tabular-nums" aria-live="polite">{{
          texts.position(index)
        }}</span>
        <button type="button" :class="CAROUSEL_BUTTON" :aria-label="texts.close" @click="close">
          <UiIcon name="close" class="size-5" />
        </button>
      </div>
      <!-- Un clic à côté de l'image ferme la fenêtre -->
      <div class="relative min-h-0 flex-1 cursor-zoom-out" @click="close">
        <img
          :key="image.url"
          :src="image.mediumUrl ?? image.url"
          :width="image.width ?? undefined"
          :height="image.height ?? undefined"
          :alt="image.alt"
          class="absolute inset-0 m-auto h-auto max-h-full w-auto max-w-full cursor-default object-contain"
          @click.stop
        />
      </div>
      <div class="flex min-h-11 items-center justify-between gap-4">
        <p class="max-w-[70ch] text-[1.0625rem] leading-snug font-semibold text-pretty">{{ image.caption }}</p>
        <div v-if="content.images.length > 1" class="flex shrink-0 gap-2">
          <button
            type="button"
            :class="CAROUSEL_BUTTON"
            :aria-label="texts.previous"
            :aria-disabled="atStart"
            @click="previous"
          >
            <UiIcon name="chevron-left" class="size-5" />
          </button>
          <button type="button" :class="CAROUSEL_BUTTON" :aria-label="texts.next" :aria-disabled="atEnd" @click="next">
            <UiIcon name="chevron-right" class="size-5" />
          </button>
        </div>
      </div>
    </template>
  </dialog>
</template>
