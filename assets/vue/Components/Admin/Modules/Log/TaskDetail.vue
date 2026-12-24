<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Détail d'une tâche en arrière-plan, en lecture seule
 */
import { UiBadge } from '@ui';
import LogDetailRow from '@admin/Modules/Log/LogDetailRow.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import {
  taskDuration,
  taskSourceLabel,
  taskStatus,
  taskTypeLabel,
} from '@/vue/Composables/Admin/Log/backgroundTaskFormat';
import { formatDateTime } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { AdminBackgroundTask } from '@/ts/Admin/Api/AdminBackgroundTask.type';

defineProps<{ data: AdminBackgroundTask }>();

const { t, bootstrap } = useAdminContext();
</script>

<template>
  <dl class="m-0">
    <LogDetailRow :label="t('log.task_detail.type')">
      {{ taskTypeLabel(data.type, t) }}
    </LogDetailRow>
    <LogDetailRow :label="t('log.task_detail.status')">
      <UiBadge :tone="taskStatus(data.status, t).tone">{{ taskStatus(data.status, t).label }}</UiBadge>
    </LogDetailRow>
    <LogDetailRow v-if="data.error" :label="t('log.task_detail.error')">
      {{ data.error }}
    </LogDetailRow>
    <LogDetailRow :label="t('log.task_detail.created_at')">
      {{ formatDateTime(data.createdAt, bootstrap.locale) }}
    </LogDetailRow>
    <LogDetailRow v-if="data.startedAt" :label="t('log.task_detail.started_at')">
      {{ formatDateTime(data.startedAt, bootstrap.locale) }}
    </LogDetailRow>
    <LogDetailRow v-if="data.finishedAt" :label="t('log.task_detail.finished_at')">
      {{ formatDateTime(data.finishedAt, bootstrap.locale) }}
    </LogDetailRow>
    <LogDetailRow v-if="data.duration !== null" :label="t('log.task_detail.duration')">
      {{ taskDuration(data.duration, t) }}
    </LogDetailRow>
    <LogDetailRow :label="t('log.task_detail.source')">
      {{ taskSourceLabel(data.source, t) }}
    </LogDetailRow>
    <LogDetailRow :label="t('log.task_detail.attempts')">
      {{ data.attempts }}
    </LogDetailRow>
  </dl>
</template>
