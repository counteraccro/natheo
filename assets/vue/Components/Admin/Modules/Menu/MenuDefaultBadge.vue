<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Menu par défaut de sa position, colonne de la liste
 */
import { UiBadge, UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';

defineProps<{ value: unknown }>();

const { t } = useAdminContext();
</script>

<template>
  <UiBadge v-if="value" tone="primary" :dot="false">
    <UiIcon name="star" class="size-3.5" />
    {{ t('menu.collection.default_badge') }}
  </UiBadge>
</template>
