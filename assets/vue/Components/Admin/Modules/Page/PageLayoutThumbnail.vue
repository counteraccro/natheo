<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Vignette d'une mise en page : un rectangle par emplacement, rangée par rangée
 */
import { computed } from 'vue';
import { pageRender } from '@/vue/Composables/Admin/Page/pageStates';

const props = defineProps<{ render: string; selected?: boolean }>();

const WIDTH = 38;
const HEIGHT = 26;
const GAP = 2;

const rects = computed(() => {
  const rows = pageRender(props.render).rows;
  const height = (HEIGHT - GAP * (rows.length - 1)) / rows.length;
  return rows.flatMap((row, i) => {
    const width = (WIDTH - GAP * (row.length - 1)) / row.length;
    return row.map((slot, j) => ({ slot, x: j * (width + GAP), y: i * (height + GAP), width, height }));
  });
});
</script>

<template>
  <svg :viewBox="`0 0 ${WIDTH} ${HEIGHT}`" class="h-[26px] w-[38px]" aria-hidden="true">
    <rect
      v-for="rect in rects"
      :key="rect.slot"
      :x="rect.x"
      :y="rect.y"
      :width="rect.width"
      :height="rect.height"
      rx="2"
      :class="selected ? 'fill-primary' : 'fill-line-strong'"
    />
  </svg>
</template>
