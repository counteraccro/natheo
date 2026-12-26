<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Bloc carrousel de Natheo-Horizon, une image à la fois sur fond nuit ou une rangée d'images
 */
import { computed, useTemplateRef } from 'vue';
import UiIcon from '@/vue/Components/Global/Ui/UiIcon.vue';
import CarouselViewer from '@/vue/Components/Front/NatheoHorizon/Block/CarouselViewer.vue';
import { CAROUSEL_BUTTON } from '@/vue/Components/Front/NatheoHorizon/Block/carouselButton';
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
/** Un segment par image ; au-delà, la position écrite suffit */
const segments = computed(() => !thumbnails.value && total.value <= 12);
</script>

<template>
  <section class="@container" :aria-label="content.title">
    <div class="flex items-end justify-between gap-6" :class="inText ? 'mb-3.5' : 'mb-6'">
      <p v-if="inText" class="text-[1.15rem] leading-snug font-bold text-fg">{{ content.title }}</p>
      <h2 v-else class="text-[clamp(1.5rem,2.4vw,2rem)]">{{ content.title }}</h2>
      <div v-if="multiple && scrollable" class="flex shrink-0 gap-2">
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

    <!-- Format à plusieurs images -->
    <ul
      v-if="multiple"
      ref="track"
      :tabindex="total > 1 ? 0 : undefined"
      :aria-label="texts.images"
      class="flex snap-x snap-mandatory gap-5 overflow-x-auto [scrollbar-width:none]"
      @scroll.passive="onScroll"
      @keydown="onKeydown"
    >
      <li
        v-for="(image, i) in content.images"
        :key="image.url"
        class="shrink-0 basis-full snap-start @lg:basis-[calc((100%-1.25rem)/2)] @4xl:basis-[calc((100%-2.5rem)/3)]"
      >
        <figure>
          <button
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
              class="aspect-4/3 w-full rounded-nh-lg bg-surface object-contain"
            />
            <span class="absolute right-2 bottom-2 grid size-9 place-items-center rounded-nh bg-night text-on-night">
              <UiIcon name="expand" class="size-4.5" />
            </span>
          </button>
          <figcaption v-if="image.caption" class="mt-3 text-[1.0625rem] leading-snug font-semibold text-pretty">
            {{ image.caption }}
          </figcaption>
        </figure>
      </li>
    </ul>

    <!-- Une image à la fois, sur fond nuit -->
    <div v-else class="overflow-hidden rounded-nh-lg bg-night text-on-night [--focus:var(--focus-on-night)]">
      <ul
        ref="track"
        :tabindex="total > 1 ? 0 : undefined"
        :aria-label="texts.images"
        class="flex snap-x snap-mandatory overflow-x-auto [scrollbar-width:none] focus-visible:-outline-offset-3"
        @scroll.passive="onScroll"
        @keydown="onKeydown"
      >
        <li v-for="(image, i) in content.images" :key="image.url" class="shrink-0 basis-full snap-start">
          <figure>
            <img
              :loading="i === 0 && !inText ? 'eager' : 'lazy'"
              v-bind="carouselImageSource(image, content.format)"
              :width="image.width ?? undefined"
              :height="image.height ?? undefined"
              :alt="image.alt"
              class="aspect-16/10 max-h-[var(--carousel-max-h,min(66svh,46rem))] w-full object-contain"
            />
            <figcaption
              v-if="image.caption"
              class="max-w-[70ch] px-5 pt-4 text-[1.0625rem] leading-snug font-semibold text-pretty @3xl:px-7 @3xl:pt-5 @3xl:text-[1.2rem]"
              :class="{ 'pb-5': total === 1 }"
            >
              {{ image.caption }}
            </figcaption>
          </figure>
        </li>
      </ul>
      <div v-if="scrollable" class="flex items-center gap-5 px-5 pt-3 pb-5 @3xl:px-7 @3xl:pb-6">
        <ol v-if="segments" class="flex min-w-0 flex-1 gap-1.5 @max-md:hidden">
          <li v-for="(image, i) in content.images" :key="image.url" class="flex-1">
            <button
              type="button"
              class="group block h-6 w-full cursor-pointer"
              :aria-label="texts.show(i)"
              :aria-current="i === index"
              @click="go(i)"
            >
              <span
                class="block h-1.5 rounded-sm transition-colors"
                :class="i === index ? 'bg-mod-full' : 'bg-mod-half/45 group-hover:bg-mod-half'"
              />
            </button>
          </li>
        </ol>
        <span
          class="mr-auto shrink-0 text-[0.95rem] text-on-night-muted tabular-nums"
          :class="{ '@md:mr-0': segments }"
          >{{ texts.position(index) }}</span
        >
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
          <button type="button" :class="CAROUSEL_BUTTON" :aria-label="texts.next" :aria-disabled="atEnd" @click="next">
            <UiIcon name="chevron-right" class="size-5" />
          </button>
        </div>
      </div>
    </div>

    <ul
      v-if="thumbnails && total > 1"
      ref="thumbnailList"
      class="mt-2 flex gap-2 overflow-x-auto p-1 [scrollbar-width:thin]"
    >
      <li v-for="(image, i) in content.images" :key="image.url" class="min-w-20 flex-1 @3xl:min-w-36">
        <button
          type="button"
          class="block w-full cursor-pointer overflow-hidden rounded-nh"
          :class="i === index ? 'shadow-[0_0_0_3px_var(--primary)]' : 'opacity-75 hover:opacity-100'"
          :aria-label="texts.show(i) + (image.caption ? ', ' + image.caption : '')"
          :aria-current="i === index"
          @click="go(i)"
        >
          <img
            :src="image.thumbnailUrl ?? image.url"
            alt=""
            loading="lazy"
            class="aspect-16/10 max-h-44 w-full object-cover object-top"
          />
        </button>
      </li>
    </ul>
    <CarouselViewer v-if="multiple" ref="viewer" :content="content" :texts="texts" />
    <p class="sr-only" aria-live="polite">{{ announce }}</p>
  </section>
</template>
