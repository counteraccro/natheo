<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Mise en page d'un menu, colonne de la liste
 */
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { menuTypeLabel } from '@/vue/Composables/Admin/Menu/menuLayouts';

defineProps<{ value: unknown }>();

const { t } = useAdminContext();
</script>

<template>
  <span>{{ t(menuTypeLabel(String(value ?? ''))) }}</span>
</template>
