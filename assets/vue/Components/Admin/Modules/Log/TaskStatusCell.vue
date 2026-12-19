<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * État d'une tâche en arrière-plan, avec l'erreur du dernier essai
 */
import { UiBadge } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { taskStatus } from '@/vue/Composables/Admin/Log/backgroundTaskFormat';
import type { AdminBackgroundTask } from '@/ts/Admin/Api/AdminBackgroundTask.type';

defineProps<{ row: AdminBackgroundTask }>();

const { t } = useAdminContext();
</script>

<template>
  <UiBadge :tone="taskStatus(row.status, t).tone">{{ taskStatus(row.status, t).label }}</UiBadge>
  <small v-if="row.error" class="mt-1 block max-w-60 truncate text-xs text-fg-subtle" :title="row.error">{{
    row.error
  }}</small>
</template>
