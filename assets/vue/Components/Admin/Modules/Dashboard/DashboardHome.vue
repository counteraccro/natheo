<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écran du tableau de bord : titre et description du module autour des blocs
 */
import DashboardScreen from '@admin/App/DashboardScreen.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';

const { t } = useAdminContext();
</script>

<template>
  <DashboardScreen
    :title="t('dashboard.screen.title')"
    :description="t('dashboard.screen.description')"
    icon="dashboard"
  />
</template>
