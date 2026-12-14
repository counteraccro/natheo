<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Détail d'une action du journal, en lecture seule, avec les liens vers les autres actions du compte et de l'élément
 */
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { UiBadge, UiIcon } from '@ui';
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
const ROW = 'grid grid-cols-[160px_minmax(0,1fr)] border-b border-line last:border-b-0 max-[860px]:grid-cols-1';
const TERM = 'py-3 pr-4 text-[13px] text-fg-subtle max-[860px]:pb-0';
const VALUE = 'm-0 py-3 [overflow-wrap:anywhere]';
const LINK = 'ui-ring rounded-sm text-[12.5px] font-semibold text-primary underline-offset-3 hover:underline';
</script>

<template>
  <dl class="m-0">
    <div :class="ROW">
      <dt :class="TERM">{{ t('log.detail.date') }}</dt>
      <dd :class="VALUE">{{ formatDateTime(data.createdAt, bootstrap.locale) }}</dd>
    </div>
    <div :class="ROW">
      <dt :class="TERM">{{ t('log.detail.user') }}</dt>
      <dd :class="VALUE">
        <template v-if="data.user">
          <b class="font-[650]">{{ data.user.login }}</b>
          <span class="mt-1 flex">
            <RouterLink :to="{ name: 'log_actions', query: { user: String(data.user.id) } }" :class="LINK">
              {{ t('log.detail.user_actions') }}
            </RouterLink>
          </span>
        </template>
        <span v-else class="text-fg-subtle">{{ t('log.actions.user_deleted') }}</span>
      </dd>
    </div>
    <div v-if="data.impersonator" :class="ROW">
      <dt :class="TERM">{{ t('log.detail.impersonator') }}</dt>
      <dd :class="VALUE">
        <span class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-warning">
          <UiIcon name="mask" class="size-4" />
          {{ t('log.detail.impersonator_text', { login: data.impersonator.login }) }}
        </span>
      </dd>
    </div>
    <div :class="ROW">
      <dt :class="TERM">{{ t('log.detail.action') }}</dt>
      <dd :class="VALUE">
        <UiBadge :tone="actionTone(data.action)" :dot="false">{{ actionLabel(data.action, t) }}</UiBadge>
      </dd>
    </div>
    <div v-if="changes.length > 0 || data.action === 'update'" :class="ROW">
      <dt :class="TERM">{{ t('log.detail.changes') }}</dt>
      <dd :class="VALUE">
        <ul v-if="changes.length > 0" class="m-0 flex list-none flex-wrap gap-1.5 p-0">
          <li
            v-for="change in changes"
            :key="change.path"
            class="inline-flex items-baseline gap-1.5 rounded-md bg-surface px-2.5 py-0.5 text-[13px] shadow-[inset_0_0_0_1px_var(--line)]"
          >
            {{ change.label }}
            <span v-if="change.label !== change.path" class="font-mono text-[11.5px] text-fg-subtle">{{
              change.path
            }}</span>
          </li>
        </ul>
        <span v-else class="text-fg-subtle">{{ t('log.detail.changes_none') }}</span>
      </dd>
    </div>
    <div :class="ROW">
      <dt :class="TERM">{{ t('log.detail.module') }}</dt>
      <dd :class="VALUE">{{ moduleLabel(menu.modules.value, data.module) }}</dd>
    </div>
    <div :class="ROW">
      <dt :class="TERM">{{ t('log.detail.item') }}</dt>
      <dd :class="VALUE">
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
      </dd>
    </div>
    <div :class="ROW">
      <dt :class="TERM">{{ t('log.detail.ip') }}</dt>
      <dd :class="VALUE" class="font-mono text-[13px]">{{ data.ip || '–' }}</dd>
    </div>
  </dl>
  <p class="m-0 mt-1 flex items-center gap-2 border-t border-line pt-3 text-[12.5px] text-fg-subtle">
    <UiIcon name="lock" class="size-4" />
    {{ t('log.detail.label_note') }}
  </p>
</template>
