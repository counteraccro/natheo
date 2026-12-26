<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Bloc carrousel de StormFront, vignettes en fil à côté de la grande image
 */
import { computed, useTemplateRef } from 'vue';
import UiIcon from '@/vue/Components/Global/Ui/UiIcon.vue';
import CarouselViewer from '@/vue/Components/Front/StormFront/Block/CarouselViewer.vue';
import { CAROUSEL_BUTTON } from '@/vue/Components/Front/StormFront/Block/carouselButton';
import { carouselImageSource, useCarousel } from '@/vue/Composables/Front/useCarousel';
import type { CarouselContent } from '@/ts/Front/Api/PageContent.type';

const props = defineProps<{
  content: CarouselContent;
  /** Cité par un texte : titre hors du plan de la page, images chargées à leur affichage */
  inText?: boolean;
}>();
const track = useTemplateRef<HTMLElement>('track');
const viewer = useTemplateRef('viewer');
const thumbnailList = useTemplateRef<HTMLElement>('thumbnailList');
const { total, index, atStart, atEnd, scrollable, announce, texts, go, previous, next, onScroll, onKeydown } =
  useCarousel(track, () => props.content, thumbnailList);
const multiple = computed(() => props.content.format === 'multiple');
const thumbnails = computed(() => props.content.format === 'thumbnails');
const progress = computed(() => (atEnd.value ? 1 : (index.value + 1) / total.value));
</script>

<template>
  <section class="@container" :aria-label="content.title">
    <p v-if="inText" class="mb-4 text-[1.2rem] leading-snug font-semibold text-fg">{{ content.title }}</p>
    <h2 v-else class="mb-5 text-[clamp(1.7rem,2.6vw,2.15rem)]">{{ content.title }}</h2>
    <div :class="{ 'grid items-start @3xl:gap-6 @3xl:grid-cols-[minmax(0,1fr)_17rem]': thumbnails && total > 1 }">
      <div class="min-w-0">
        <ul
          ref="track"
          :tabindex="total > 1 ? 0 : undefined"
          :aria-label="texts.images"
          class="flex snap-x snap-mandatory overflow-x-auto [scrollbar-width:none]"
          :class="{ 'gap-3': multiple }"
          @scroll.passive="onScroll"
          @keydown="onKeydown"
        >
          <li
            v-for="(image, i) in content.images"
            :key="image.url"
            class="shrink-0 snap-start"
            :class="multiple ? 'basis-[86%] @lg:basis-[44%] @4xl:basis-[30%]' : 'basis-full'"
          >
            <figure>
              <button
                v-if="multiple"
                type="button"
                class="relative block w-full cursor-zoom-in focus-visible:-outline-offset-3"
                @click="viewer?.open(i)"
              >
                <span class="sr-only">{{ texts.enlarge(i) }}</span>
                <img
                  :loading="i === 0 && !inText ? 'eager' : 'lazy'"
                  v-bind="carouselImageSource(image, content.format)"
                  :width="image.width ?? undefined"
                  :height="image.height ?? undefined"
                  :alt="image.alt"
                  class="aspect-4/3 w-full bg-thread object-contain"
                />
                <span class="absolute right-2 bottom-2 grid size-9 place-items-center rounded-sf bg-rail text-on-rail">
                  <UiIcon name="expand" class="size-4.5" />
                </span>
              </button>
              <img
                v-else
                :loading="i === 0 && !inText ? 'eager' : 'lazy'"
                v-bind="carouselImageSource(image, content.format)"
                :width="image.width ?? undefined"
                :height="image.height ?? undefined"
                :alt="image.alt"
                class="aspect-16/10 max-h-[var(--carousel-max-h,70svh)] w-full bg-thread object-contain"
              />
              <figcaption v-if="image.caption" class="mt-3 max-w-[70ch] text-pretty">{{ image.caption }}</figcaption>
            </figure>
          </li>
        </ul>
        <div v-if="scrollable" class="mt-4 flex items-center gap-4">
          <div class="flex shrink-0 gap-2">
            <button
              type="button"
              :class="CAROUSEL_BUTTON"
              :aria-label="texts.previous"
              :aria-disabled="atStart"
              @click="previous"
            >
              <UiIcon name="chevron-left" class="size-5" />
            </button>
            <button
              type="button"
              :class="CAROUSEL_BUTTON"
              :aria-label="texts.next"
              :aria-disabled="atEnd"
              @click="next"
            >
              <UiIcon name="chevron-right" class="size-5" />
            </button>
          </div>
          <div class="relative h-1.25 flex-1 overflow-hidden rounded-[2px] bg-line" aria-hidden="true">
            <span
              class="absolute inset-0 origin-left bg-primary transition-transform duration-200"
              :style="{ transform: `scaleX(${progress})` }"
            />
          </div>
          <span v-if="!multiple" class="shrink-0 font-mono text-[0.82rem] text-fg-muted">{{
            texts.position(index)
          }}</span>
        </div>
      </div>

      <!-- Vignettes en fil -->
      <ol
        v-if="thumbnails && total > 1"
        ref="thumbnailList"
        class="mt-5 max-h-96 overflow-y-auto border-t border-line bg-thread @3xl:mt-0 @3xl:max-h-[34rem] @3xl:border-l"
      >
        <li v-for="(image, i) in content.images" :key="image.url" class="border-b border-line">
          <button
            type="button"
            class="flex min-h-11 w-full cursor-pointer items-center gap-3.5 py-3 pr-3 pl-4 text-left focus-visible:-outline-offset-3"
            :class="
              i === index
                ? 'bg-page font-semibold text-primary shadow-[inset_4px_0_0_var(--primary)]'
                : 'hover:underline'
            "
            :aria-current="i === index"
            @click="go(i)"
          >
            <img
              :src="image.thumbnailUrl ?? image.url"
              alt=""
              loading="lazy"
              class="aspect-4/3 w-20 shrink-0 object-cover object-top"
            />
            <span class="line-clamp-2 min-w-0 text-[0.95rem] leading-snug">{{ image.caption ?? texts.show(i) }}</span>
          </button>
        </li>
      </ol>
    </div>
    <CarouselViewer v-if="multiple" ref="viewer" :content="content" :texts="texts" />
    <p class="sr-only" aria-live="polite">{{ announce }}</p>
  </section>
</template>
