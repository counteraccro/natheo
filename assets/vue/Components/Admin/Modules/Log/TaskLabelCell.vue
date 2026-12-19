<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Libellé d'une tâche en arrière-plan et son type
 */
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { taskTypeLabel } from '@/vue/Composables/Admin/Log/backgroundTaskFormat';
import type { AdminBackgroundTask } from '@/ts/Admin/Api/AdminBackgroundTask.type';

defineProps<{ row: AdminBackgroundTask }>();

const { t } = useAdminContext();
</script>

<template>
  <b class="font-semibold [overflow-wrap:anywhere]">{{ row.label }}</b>
  <small v-if="row.label !== taskTypeLabel(row.type, t)" class="mt-0.5 block text-xs text-fg-subtle">
    {{ taskTypeLabel(row.type, t) }}
  </small>
</template>
