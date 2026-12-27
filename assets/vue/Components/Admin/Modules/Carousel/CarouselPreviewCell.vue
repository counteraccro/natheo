<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Aperçu d'un carrousel dans la liste : première image et les deux suivantes
 */
import { computed } from 'vue';
import { UiIcon } from '@ui';
import type { ScreenItem } from '@/ts/Admin/Screen/Screen.type';

const props = defineProps<{
  row: ScreenItem;
  value: unknown;
  /** Première image seule, pour une liste étroite */
  compact?: boolean;
}>();

const urls = computed(() =>
  Array.isArray(props.value) ? (props.value as string[]).slice(0, props.compact ? 1 : 3) : []
);
const placeOf = (index: number): string => {
  if (urls.value.length === 1) return 'col-span-2 row-span-2';
  return index === 0 || urls.value.length === 2 ? 'row-span-2' : '';
};
</script>

<template>
  <span
    v-if="urls.length"
    class="grid h-11 shrink-0 grid-cols-[2fr_1fr] grid-rows-2 gap-0.5 overflow-hidden rounded-md"
    :class="[compact ? 'w-14' : 'w-[92px]', row.disabled && 'opacity-60 grayscale']"
  >
    <img
      v-for="(url, index) in urls"
      :key="url"
      :src="url"
      alt=""
      loading="lazy"
      class="size-full min-h-0 bg-surface object-cover object-left-top"
      :class="placeOf(index)"
    />
  </span>
  <span
    v-else
    class="grid h-11 shrink-0 place-items-center rounded-md border border-dashed border-line-strong text-fg-subtle"
    :class="compact ? 'w-14' : 'w-[92px]'"
  >
    <UiIcon name="image" class="size-4" />
  </span>
</template>
