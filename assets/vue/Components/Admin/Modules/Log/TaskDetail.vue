<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Détail d'une tâche en arrière-plan, en lecture seule
 */
import { UiBadge } from '@ui';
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
const ROW = 'grid grid-cols-[160px_minmax(0,1fr)] border-b border-line last:border-b-0 max-[860px]:grid-cols-1';
const TERM = 'py-3 pr-4 text-[13px] text-fg-subtle max-[860px]:pb-0';
const VALUE = 'm-0 py-3 [overflow-wrap:anywhere]';
</script>

<template>
  <dl class="m-0">
    <div :class="ROW">
      <dt :class="TERM">{{ t('log.task_detail.type') }}</dt>
      <dd :class="VALUE">{{ taskTypeLabel(data.type, t) }}</dd>
    </div>
    <div :class="ROW">
      <dt :class="TERM">{{ t('log.task_detail.status') }}</dt>
      <dd :class="VALUE">
        <UiBadge :tone="taskStatus(data.status, t).tone">{{ taskStatus(data.status, t).label }}</UiBadge>
      </dd>
    </div>
    <div v-if="data.error" :class="ROW">
      <dt :class="TERM">{{ t('log.task_detail.error') }}</dt>
      <dd :class="VALUE">{{ data.error }}</dd>
    </div>
    <div :class="ROW">
      <dt :class="TERM">{{ t('log.task_detail.created_at') }}</dt>
      <dd :class="VALUE">{{ formatDateTime(data.createdAt, bootstrap.locale) }}</dd>
    </div>
    <div v-if="data.startedAt" :class="ROW">
      <dt :class="TERM">{{ t('log.task_detail.started_at') }}</dt>
      <dd :class="VALUE">{{ formatDateTime(data.startedAt, bootstrap.locale) }}</dd>
    </div>
    <div v-if="data.finishedAt" :class="ROW">
      <dt :class="TERM">{{ t('log.task_detail.finished_at') }}</dt>
      <dd :class="VALUE">{{ formatDateTime(data.finishedAt, bootstrap.locale) }}</dd>
    </div>
    <div v-if="data.duration !== null" :class="ROW">
      <dt :class="TERM">{{ t('log.task_detail.duration') }}</dt>
      <dd :class="VALUE">{{ taskDuration(data.duration, t) }}</dd>
    </div>
    <div :class="ROW">
      <dt :class="TERM">{{ t('log.task_detail.source') }}</dt>
      <dd :class="VALUE">{{ taskSourceLabel(data.source, t) }}</dd>
    </div>
    <div :class="ROW">
      <dt :class="TERM">{{ t('log.task_detail.attempts') }}</dt>
      <dd :class="VALUE">{{ data.attempts }}</dd>
    </div>
  </dl>
</template>
