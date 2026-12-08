<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tableau de bord : blocs visibles des modules, donnés au rendu du thème actif une fois les textes de leurs modules
 * chargés
 */
import { computed, onBeforeUnmount, ref, watch, watchEffect } from 'vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useAdminTheme, toComponent } from '@/vue/Composables/Admin/Screen/adminTheme';
import { useDashboardBlocks } from '@/vue/Composables/Admin/Dashboard/dashboardBlocks';
import type { DashboardScreenState } from '@/ts/Admin/Dashboard/DashboardBlock.type';
import type { IconName } from '@/ts/Global/Ui/UiIcon.type';

const props = defineProps<{ title: string; description: string; icon: IconName }>();

const { page, translator } = useAdminContext();
const component = toComponent(useAdminTheme().screens.dashboard);
const blocks = useDashboardBlocks();
const ready = ref<DashboardScreenState['blocks']>([]);
watch(
  blocks,
  async (visible) => {
    const domains = new Set(visible.flatMap((block) => block.domains));
    await Promise.all([...domains].map((domain) => translator.loadDomain(domain)));
    if (blocks.value === visible) ready.value = visible;
  },
  { immediate: true }
);
const screen = computed<DashboardScreenState>(() => ({
  title: props.title,
  description: props.description,
  icon: props.icon,
  blocks: ready.value,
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
