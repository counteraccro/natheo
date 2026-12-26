<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Bloc carrousel de Natheo-Base
 */
import { computed, useTemplateRef } from 'vue';
import CarouselViewer from '@/vue/Components/Front/NatheoBase/Block/CarouselViewer.vue';
import { CAROUSEL_BUTTON } from '@/vue/Components/Front/NatheoBase/Block/carouselButton';
import { carouselImageSource, useCarousel } from '@/vue/Composables/Front/useCarousel';
import type { CarouselContent } from '@/ts/Front/Api/PageContent.type';

const props = defineProps<{
  content: CarouselContent;
  /** Cité par un texte : titre hors du plan de la page, images chargées à leur affichage */
  inText?: boolean;
}>();
const track = useTemplateRef<HTMLElement>('track');
const viewer = useTemplateRef('viewer');
const { total, index, atStart, atEnd, scrollable, announce, texts, go, previous, next, onScroll, onKeydown } =
  useCarousel(track, () => props.content);
const multiple = computed(() => props.content.format === 'multiple');
</script>

<template>
  <section class="@container space-y-4" :aria-label="content.title">
    <p v-if="inText" class="text-lg font-semibold">{{ content.title }}</p>
    <h2 v-else class="text-2xl font-semibold">{{ content.title }}</h2>
    <ul
      ref="track"
      :tabindex="total > 1 ? 0 : undefined"
      :aria-label="texts.images"
      class="flex snap-x snap-mandatory gap-4 overflow-x-auto [scrollbar-width:none]"
      @scroll.passive="onScroll"
      @keydown="onKeydown"
    >
      <li
        v-for="(image, i) in content.images"
        :key="image.url"
        class="shrink-0 basis-full snap-start"
        :class="{ '@md:basis-[calc((100%-1rem)/2)] @3xl:basis-[calc((100%-2rem)/3)]': multiple }"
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
              class="aspect-4/3 w-full bg-gray-100 object-contain dark:bg-gray-800"
            />
            <span
              class="absolute right-2 bottom-2 bg-white px-2 py-1 text-sm text-gray-900 dark:bg-gray-950 dark:text-gray-100"
              aria-hidden="true"
              >{{ texts.enlargeShort }}</span
            >
          </button>
          <img
            v-else
            :loading="i === 0 && !inText ? 'eager' : 'lazy'"
            v-bind="carouselImageSource(image, content.format)"
            :width="image.width ?? undefined"
            :height="image.height ?? undefined"
            :alt="image.alt"
            class="aspect-16/10 max-h-[var(--carousel-max-h,70svh)] w-full bg-gray-100 object-contain dark:bg-gray-800"
          />
          <figcaption v-if="image.caption" class="mt-2 text-sm">{{ image.caption }}</figcaption>
        </figure>
      </li>
    </ul>
    <div v-if="scrollable" class="flex items-center gap-3">
      <button
        type="button"
        :class="CAROUSEL_BUTTON"
        :aria-label="texts.previous"
        :aria-disabled="atStart"
        @click="previous"
      >
        {{ texts.previousShort }}
      </button>
      <button type="button" :class="CAROUSEL_BUTTON" :aria-label="texts.next" :aria-disabled="atEnd" @click="next">
        {{ texts.nextShort }}
      </button>
      <span v-if="!multiple" class="text-sm">{{ texts.position(index) }}</span>
    </div>
    <ul v-if="content.format === 'thumbnails' && total > 1" class="flex flex-wrap gap-2">
      <li v-for="(image, i) in content.images" :key="image.url">
        <button
          type="button"
          class="block w-24 cursor-pointer border-2 p-0.5 @3xl:w-36"
          :class="i === index ? 'border-gray-900 dark:border-gray-100' : 'border-transparent'"
          :aria-label="texts.show(i) + (image.caption ? ', ' + image.caption : '')"
          :aria-current="i === index"
          @click="go(i)"
        >
          <img :src="image.thumbnailUrl ?? image.url" alt="" loading="lazy" class="aspect-16/10 w-full object-cover" />
        </button>
      </li>
    </ul>
    <CarouselViewer v-if="multiple" ref="viewer" :content="content" :texts="texts" />
    <p class="sr-only" aria-live="polite">{{ announce }}</p>
  </section>
</template>
