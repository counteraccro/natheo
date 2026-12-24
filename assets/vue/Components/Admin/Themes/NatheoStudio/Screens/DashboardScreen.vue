<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rendu Natheo-Studio du tableau de bord : en-tête de page puis blocs en panneaux sur deux colonnes
 */
import { AdminPageHeader } from '@ui';
import { blockComponent } from '@/vue/Composables/Admin/Dashboard/dashboardBlocks';
import type { AdminScreenProps } from '@/ts/Admin/Theme/AdminTheme.type';
import type { DashboardScreenState } from '@/ts/Admin/Dashboard/DashboardBlock.type';

defineProps<AdminScreenProps<DashboardScreenState>>();
</script>

<template>
  <AdminPageHeader :title="screen.title" :description="screen.description" :icon="screen.icon" />
  <div class="mt-6 grid grid-cols-2 gap-5 max-lg:grid-cols-1">
    <div
      v-for="block in screen.blocks"
      :key="block.id"
      class="empty:hidden"
      :class="block.size === 'full' ? 'col-span-full' : ''"
    >
      <component :is="blockComponent(block)" :block="block" />
    </div>
  </div>
</template>
