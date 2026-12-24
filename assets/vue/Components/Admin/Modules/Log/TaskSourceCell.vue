<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ce qui a traité une tâche en arrière-plan
 */
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { taskSourceLabel } from '@/vue/Composables/Admin/Log/backgroundTaskFormat';
import type { AdminBackgroundTask } from '@/ts/Admin/Api/AdminBackgroundTask.type';

defineProps<{ row: AdminBackgroundTask }>();

const { t } = useAdminContext();
</script>

<template>
  <span>{{ taskSourceLabel(row.source, t) }}</span>
</template>
