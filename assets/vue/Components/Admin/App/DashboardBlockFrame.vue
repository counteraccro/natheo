<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Cadre d'un bloc du tableau de bord, rendu par le thème actif autour du contenu du module
 */
import { useAdminTheme, toComponent } from '@/vue/Composables/Admin/Screen/adminTheme';
import type { DashboardBlockFrameProps } from '@/ts/Admin/Dashboard/DashboardBlock.type';

defineProps<DashboardBlockFrameProps>();
defineSlots<{ default?: () => unknown; aside?: () => unknown }>();

const frame = toComponent(useAdminTheme().screens.dashboardBlock);
</script>

<template>
  <component
    :is="frame"
    :block="block"
    :title="title"
    :icon="icon"
    :count="count"
    :more="more"
    :bare="bare"
    :tone="tone"
  >
    <slot />
    <template v-if="$slots.aside" #aside><slot name="aside" /></template>
  </component>
</template>
