<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Action du journal et, pour une modification, les champs modifiés
 */
import { computed } from 'vue';
import { UiBadge } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { actionLabel, actionTone, changeLabel, useChangeLabels } from '@/vue/Composables/Admin/Log/actionLogFormat';
import type { AdminActionLog } from '@/ts/Admin/Api/AdminActionLog.type';

const props = defineProps<{ row: AdminActionLog }>();

const { t, bootstrap } = useAdminContext();
const labels = useChangeLabels(() => props.row.module);
const changes = computed(() =>
  (props.row.changes ?? []).map((path) => changeLabel(path, labels.value, t, bootstrap.locale)).join(', ')
);
</script>

<template>
  <UiBadge :tone="actionTone(row.action)" :dot="false">{{ actionLabel(row.action, t) }}</UiBadge>
  <small v-if="changes" class="mt-1 block max-w-60 truncate text-xs text-fg-subtle" :title="changes">{{
    changes
  }}</small>
</template>
