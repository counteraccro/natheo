<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tableau de bord : blocs visibles des modules, donnés au rendu du thème actif
 */
import { computed, onBeforeUnmount, watchEffect } from 'vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useAdminTheme, toComponent } from '@/vue/Composables/Admin/Screen/adminTheme';
import { useDashboardBlocks } from '@/vue/Composables/Admin/Dashboard/dashboardBlocks';
import type { DashboardScreenState } from '@/ts/Admin/Dashboard/DashboardBlock.type';
import type { IconName } from '@/ts/Global/Ui/UiIcon.type';

const props = defineProps<{ title: string; description: string; icon: IconName }>();

const { page } = useAdminContext();
const component = toComponent(useAdminTheme().screens.dashboard);
const blocks = useDashboardBlocks();
const screen = computed<DashboardScreenState>(() => ({
  title: props.title,
  description: props.description,
  icon: props.icon,
  blocks: blocks.value,
}));

const current = computed(() => ({ title: props.title, icon: props.icon }));
watchEffect(() => (page.value = current.value));
onBeforeUnmount(() => {
  if (page.value === current.value) page.value = null;
});
</script>

<template>
  <component :is="component" :screen="screen" />
</template>
