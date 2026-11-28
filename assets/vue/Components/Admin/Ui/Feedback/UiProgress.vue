<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Barre de progression accessible ; sans valeur, la progression est indéterminée
 */
import { computed } from 'vue';

const props = withDefaults(defineProps<{ label: string; value?: number | null; max?: number }>(), {
  value: null,
  max: 100,
});

const current = computed(() => (props.value === null ? null : Math.min(props.max, Math.max(0, props.value))));
const width = computed(() => (current.value === null ? undefined : (current.value / props.max) * 100 + '%'));
</script>

<template>
  <div
    role="progressbar"
    :aria-label="label"
    aria-valuemin="0"
    :aria-valuemax="max"
    :aria-valuenow="current ?? undefined"
    class="relative h-1.5 w-full overflow-hidden rounded-full bg-line"
  >
    <span
      class="absolute inset-y-0 left-0 rounded-full bg-primary"
      :class="current === null ? 'ui-progress-indeterminate w-2/5' : 'transition-[width] duration-200 ease-linear'"
      :style="{ width }"
    />
  </div>
</template>
