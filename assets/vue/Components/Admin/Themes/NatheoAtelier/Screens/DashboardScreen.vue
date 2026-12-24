<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rendu Natheo-Atelier du tableau de bord : titre, blocs pleine largeur en bandeaux puis colonnes de l'établi
 */
import { computed } from 'vue';
import { blockComponent } from '@/vue/Composables/Admin/Dashboard/dashboardBlocks';
import type { AdminScreenProps } from '@/ts/Admin/Theme/AdminTheme.type';
import type { DashboardScreenState } from '@/ts/Admin/Dashboard/DashboardBlock.type';

const props = defineProps<AdminScreenProps<DashboardScreenState>>();

const strips = computed(() => props.screen.blocks.filter((block) => block.size === 'full'));
const columns = computed(() => props.screen.blocks.filter((block) => block.size !== 'full'));
</script>

<template>
  <div class="px-[18px] pt-6 pb-16">
    <div class="mb-[18px] flex flex-wrap items-baseline gap-x-3.5 gap-y-1">
      <h1 class="m-0 text-xl font-[650] tracking-[-0.01em]">{{ screen.title }}</h1>
      <p class="m-0 text-sm text-fg-subtle">{{ screen.description }}</p>
    </div>
    <div v-for="block in strips" :key="block.id" class="mb-[18px] empty:hidden">
      <component :is="blockComponent(block)" :block="block" />
    </div>
    <div class="grid grid-cols-[repeat(auto-fill,minmax(340px,1fr))] gap-3.5 max-md:grid-cols-1">
      <component :is="blockComponent(block)" v-for="block in columns" :key="block.id" :block="block" />
    </div>
  </div>
</template>
