<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Détail d'une action du journal, en lecture seule, avec les liens vers les autres actions du compte et de l'élément
 */
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { UiBadge, UiIcon } from '@ui';
import LogDetailRow from '@admin/Modules/Log/LogDetailRow.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import {
  actionLabel,
  actionTone,
  changeLabel,
  moduleLabel,
  useChangeLabels,
} from '@/vue/Composables/Admin/Log/actionLogFormat';
import { formatDateTime } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { AdminActionLog } from '@/ts/Admin/Api/AdminActionLog.type';

const props = defineProps<{ data: AdminActionLog }>();

const { t, bootstrap, menu } = useAdminContext();
const labels = useChangeLabels(() => props.data.module);
const changes = computed(() =>
  (props.data.changes ?? []).map((path) => ({ path, label: changeLabel(path, labels.value, t, bootstrap.locale) }))
);
const LINK = 'ui-ring rounded-sm text-[12.5px] font-semibold text-primary underline-offset-3 hover:underline';
</script>

<template>
  <dl class="m-0">
    <LogDetailRow :label="t('log.detail.date')">
      {{ formatDateTime(data.createdAt, bootstrap.locale) }}
    </LogDetailRow>
    <LogDetailRow :label="t('log.detail.user')">
      <template v-if="data.user">
        <b class="font-[650]">{{ data.user.login }}</b>
        <span class="mt-1 flex">
          <RouterLink :to="{ name: 'log_actions', query: { user: String(data.user.id) } }" :class="LINK">
            {{ t('log.detail.user_actions') }}
          </RouterLink>
        </span>
      </template>
      <span v-else class="text-fg-subtle">{{ t('log.actions.user_deleted') }}</span>
    </LogDetailRow>
    <LogDetailRow v-if="data.impersonator" :label="t('log.detail.impersonator')">
      <span class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-warning">
        <UiIcon name="mask" class="size-4" />
        {{ t('log.detail.impersonator_text', { login: data.impersonator.login }) }}
      </span>
    </LogDetailRow>
    <LogDetailRow :label="t('log.detail.action')">
      <UiBadge :tone="actionTone(data.action)" :dot="false">{{ actionLabel(data.action, t) }}</UiBadge>
    </LogDetailRow>
    <LogDetailRow v-if="changes.length > 0 || data.action === 'update'" :label="t('log.detail.changes')">
      <ul v-if="changes.length > 0" class="m-0 flex list-none flex-wrap gap-1.5 p-0">
        <li
          v-for="change in changes"
          :key="change.path"
          class="rounded-md bg-surface px-2.5 py-0.5 text-[13px] shadow-[inset_0_0_0_1px_var(--line)]"
        >
          {{ change.label }}
        </li>
      </ul>
      <span v-else class="text-fg-subtle">{{ t('log.detail.changes_none') }}</span>
    </LogDetailRow>
    <LogDetailRow :label="t('log.detail.module')">
      {{ moduleLabel(menu.modules.value, data.module) }}
    </LogDetailRow>
    <LogDetailRow :label="t('log.detail.item')">
      <b class="font-semibold">{{ data.label || '–' }}</b>
      <span class="block font-mono text-xs text-fg-subtle">
        {{ data.resource }}<template v-if="data.resourceId"> #{{ data.resourceId }}</template>
      </span>
      <span v-if="data.resourceId" class="mt-1 flex">
        <RouterLink
          :to="{ name: 'log_actions', query: { resource: data.resource, resourceId: data.resourceId } }"
          :class="LINK"
        >
          {{ t('log.detail.item_actions') }}
        </RouterLink>
      </span>
    </LogDetailRow>
    <LogDetailRow :label="t('log.detail.ip')">
      <span class="font-mono text-[13px]">{{ data.ip || '–' }}</span>
    </LogDetailRow>
  </dl>
  <p class="m-0 mt-1 flex items-center gap-2 border-t border-line pt-3 text-[12.5px] text-fg-subtle">
    <UiIcon name="lock" class="size-4" />
    {{ t('log.detail.label_note') }}
  </p>
</template>
