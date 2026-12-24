<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Statut de publication d'une page, colonne de la liste
 */
import { computed } from 'vue';
import { UiBadge, UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { pageStatus } from '@/vue/Composables/Admin/Page/pageStates';

const props = defineProps<{ value: unknown }>();

const { t } = useAdminContext();
const status = computed(() => pageStatus(String(props.value ?? '')));
</script>

<template>
  <UiBadge :tone="status.tone" :dot="false">
    <UiIcon :name="status.icon" class="size-3.5" />
    {{ t(status.label) }}
  </UiBadge>
</template>
