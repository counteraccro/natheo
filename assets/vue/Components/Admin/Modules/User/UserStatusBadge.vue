<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Statut d'un compte, colonne de la liste : actif, désactivé ou anonymisé
 */
import { computed } from 'vue';
import { UiBadge, UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdminUser } from '@/ts/Admin/Api/AdminUser.type';

const props = defineProps<{ row: AdminUser }>();

const { t } = useAdminContext();
const status = computed(() =>
  props.row.anonymous
    ? { tone: 'neutral' as const, icon: 'eye-slash' as const, label: t('user.collection.status_anonymous') }
    : props.row.disabled
      ? { tone: 'neutral' as const, icon: 'ban' as const, label: t('user.collection.status_disabled') }
      : { tone: 'success' as const, icon: 'check-circle' as const, label: t('user.collection.status_enabled') }
);
</script>

<template>
  <UiBadge :tone="status.tone" :dot="false">
    <UiIcon :name="status.icon" class="size-3.5" />
    {{ status.label }}
  </UiBadge>
</template>
