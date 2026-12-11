<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Statut d'un token, colonne de la liste : actif, expiré ou désactivé
 */
import { computed } from 'vue';
import { UiBadge, UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdminApiToken } from '@/ts/Admin/Api/AdminApiToken.type';

const props = defineProps<{ row: AdminApiToken }>();

const { t } = useAdminContext();
const status = computed(() =>
  props.row.disabled
    ? { tone: 'neutral' as const, icon: 'ban' as const, label: t('api_token.collection.status_disabled') }
    : props.row.expired
      ? { tone: 'warning' as const, icon: 'clock' as const, label: t('api_token.collection.status_expired') }
      : { tone: 'success' as const, icon: 'check-circle' as const, label: t('api_token.collection.status_enabled') }
);
</script>

<template>
  <UiBadge :tone="status.tone" :dot="false">
    <UiIcon :name="status.icon" class="size-3.5" />
    {{ status.label }}
  </UiBadge>
</template>
