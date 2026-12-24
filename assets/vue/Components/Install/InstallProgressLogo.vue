<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Logo dont les blocs se remplissent avec les étapes, plan des petits écrans
 */
import { computed } from 'vue';
import { INSTALL_SCREENS } from '@/vue/Composables/Install/useInstallation';
import { useInstallContext } from '@/vue/Composables/Install/useInstallContext';

const { installation } = useInstallContext();

const BLOCKS = [
  { x: 4, y: 4, width: 56, height: 17, color: 'var(--mod-full)' },
  { x: 4, y: 24, width: 26.5, height: 17, color: 'var(--mod-half)' },
  { x: 33.5, y: 24, width: 26.5, height: 17, color: 'var(--mod-half)' },
  { x: 4, y: 44, width: 16.6, height: 16, color: 'var(--mod-third-a)' },
  { x: 23.7, y: 44, width: 16.6, height: 16, color: 'var(--mod-third-a)' },
  { x: 43.4, y: 44, width: 16.6, height: 16, color: 'var(--mod-third-b)' },
];

const blocks = computed(() => {
  const current = INSTALL_SCREENS.indexOf(installation.screen.value);
  return BLOCKS.map(({ color, ...shape }, index) =>
    index < current || installation.screen.value === 'finished'
      ? { ...shape, fill: color }
      : {
          ...shape,
          fill: 'none',
          stroke: index === current ? 'var(--primary)' : 'var(--line-strong)',
          'stroke-width': 2,
        }
  );
});
</script>

<template>
  <svg viewBox="0 0 64 64" aria-hidden="true" focusable="false">
    <rect v-for="(block, index) in blocks" :key="index" rx="3" v-bind="block" />
  </svg>
</template>
