<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Schéma d'un format de carrousel, rempli avec ses images
 */
import { computed } from 'vue';
import type { CarouselFormat } from '@/ts/Global/Carousel/CarouselFormat.type';

const props = defineProps<{
  format: CarouselFormat;
  /** Adresses des images, dans l'ordre */
  pictures: string[];
}>();

const cells = computed(() => ({ full_width: [0], thumbnails: [0, 0, 1, 2, 3], multiple: [0, 1, 2] })[props.format]);
const dots = computed(() => Math.min(Math.max(props.pictures.length, 3), 7));
const cellClass = (position: number): string => {
  if (props.format === 'full_width') return 'size-full';
  if (props.format === 'multiple') return 'aspect-4/3 rounded-[3px]';
  if (position === 0) return 'col-span-4 size-full rounded-[3px]';
  return position === 1
    ? 'size-full rounded-[3px] outline-2 -outline-offset-2 outline-primary'
    : 'size-full rounded-[3px]';
};
</script>

<template>
  <span
    class="relative grid aspect-16/10 gap-1 overflow-hidden rounded-md bg-surface"
    :class="{
      'grid-cols-4 grid-rows-[minmax(0,1fr)_24%]': format === 'thumbnails',
      'grid-cols-[repeat(3,42%)] content-center': format === 'multiple',
    }"
    aria-hidden="true"
  >
    <span
      v-for="(picture, position) in cells"
      :key="position"
      class="block min-h-0 min-w-0 overflow-hidden bg-line-strong"
      :class="cellClass(position)"
    >
      <img v-if="pictures[picture]" :src="pictures[picture]" alt="" class="size-full object-cover" />
    </span>
    <span v-if="format === 'full_width'" class="absolute inset-x-0 bottom-1.5 flex justify-center gap-1">
      <span
        v-for="dot in dots"
        :key="dot"
        class="h-[5px] rounded-full bg-on-image-badge shadow-[0_0_2px_rgb(0_0_0/0.6)]"
        :class="dot === 1 ? 'w-3' : 'w-[5px] opacity-65'"
      />
    </span>
  </span>
</template>
