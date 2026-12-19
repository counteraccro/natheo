<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Compte d'une action du journal, avec le compte qui s'en est fait passer pour lui
 */
import { UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdminActionLog } from '@/ts/Admin/Api/AdminActionLog.type';

defineProps<{ row: AdminActionLog }>();

const { t } = useAdminContext();
</script>

<template>
  <span class="grid gap-0.5">
    <b v-if="row.user" class="font-[650]">{{ row.user.login }}</b>
    <span v-else class="text-fg-subtle">{{ t('log.actions.user_deleted') }}</span>
    <span v-if="row.impersonator" class="inline-flex items-center gap-1 text-xs font-semibold text-warning">
      <UiIcon name="mask" class="size-3.5" />
      {{ t('log.actions.impersonated_by', { login: row.impersonator.login }) }}
    </span>
  </span>
</template>
