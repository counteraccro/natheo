<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Catégorie d'une page, colonne de la liste
 */
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { pageCategoryLabel } from '@/vue/Composables/Admin/Page/pageStates';

defineProps<{ value: unknown }>();

const { t } = useAdminContext();
</script>

<template>
  <span class="text-fg-muted">{{ t(pageCategoryLabel(String(value ?? ''))) }}</span>
</template>
