<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Repère d'une position de menu : page miniature, zone du menu en couleur
 */
import type { MenuPosition } from '@/ts/Front/Api/Menu.type';

defineProps<{ position: MenuPosition; muted?: boolean }>();

const ZONES: Record<MenuPosition, { x: number; y: number; width: number; height: number }> = {
  header: { x: 3, y: 3, width: 50, height: 8 },
  left: { x: 3, y: 3, width: 13, height: 34 },
  right: { x: 40, y: 3, width: 13, height: 34 },
  footer: { x: 3, y: 29, width: 50, height: 8 },
};
</script>

<template>
  <svg viewBox="0 0 56 40" class="shrink-0" aria-hidden="true">
    <rect class="fill-bg stroke-line-strong" x="0.5" y="0.5" width="55" height="39" rx="4" />
    <rect :class="muted ? 'fill-field' : 'fill-primary'" v-bind="ZONES[position]" rx="2" />
  </svg>
</template>
