<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtres du journal des actions au-dessus de la liste : compte, module, action, période et élément suivi
 */
import { computed, onMounted, shallowRef } from 'vue';
import { UiIcon, UiInput, UiSelect } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { dayOf } from '@/vue/Composables/Admin/Screen/screenFormat';
import { actionLabel, moduleLabel } from '@/vue/Composables/Admin/Log/actionLogFormat';
import type { CollectionScreenState } from '@/ts/Admin/Screen/CollectionScreen.type';
import type { AdminActionLog, AdminActionLogFilterValues } from '@/ts/Admin/Api/AdminActionLog.type';

const props = defineProps<{ screen: CollectionScreenState<AdminActionLog> }>();

const { t, api, menu } = useAdminContext();
const filter = props.screen.filter;
const values = shallowRef<AdminActionLogFilterValues>({ users: [], modules: [], actions: [] });
const today = dayOf(new Date());

const users = computed(() => [
  { value: '', label: t('log.actions.filter_user_all') },
  ...values.value.users.map((user) => ({ value: String(user.id), label: user.login })),
]);
const modules = computed(() => [
  { value: '', label: t('log.actions.filter_module_all') },
  ...values.value.modules
    .map((id) => ({ value: id, label: moduleLabel(menu.modules.value, id) }))
    .sort((a, b) => a.label.localeCompare(b.label)),
]);
const actions = computed(() => [
  { value: '', label: t('log.actions.filter_action_all') },
  ...values.value.actions.map((action) => ({ value: action, label: actionLabel(action, t) })),
]);
const clearResource = (): void => {
  filter.resource.value = '';
  filter.resourceId.value = '';
};

onMounted(async () => {
  try {
    values.value = await api.get<AdminActionLogFilterValues>('/admin/action_log_filter_values');
  } catch {
    // Listes réduites à « Tous » : le journal reste lisible
  }
});
</script>

<template>
  <div class="mb-4 flex flex-wrap items-center gap-2">
    <div class="w-full sm:w-[190px]">
      <UiSelect
        v-model="filter.user.value"
        :options="users"
        size="sm"
        :aria-label="t('log.actions.filter_user_label')"
      />
    </div>
    <div class="w-full sm:w-[190px]">
      <UiSelect
        v-model="filter.module.value"
        :options="modules"
        size="sm"
        :aria-label="t('log.actions.filter_module_label')"
      />
    </div>
    <div class="w-full sm:w-[190px]">
      <UiSelect
        v-model="filter.action.value"
        :options="actions"
        size="sm"
        :aria-label="t('log.actions.filter_action_label')"
      />
    </div>
    <span class="flex items-center gap-2">
      <UiInput
        v-model="filter.from.value"
        type="date"
        :max="filter.to.value || today"
        class="h-8 w-[145px] text-[13px]"
        :aria-label="t('log.actions.filter_from_label')"
      />
      <span class="text-[13px] text-fg-subtle" aria-hidden="true">{{ t('log.actions.filter_to_separator') }}</span>
      <UiInput
        v-model="filter.to.value"
        type="date"
        :min="filter.from.value || undefined"
        :max="today"
        class="h-8 w-[145px] text-[13px]"
        :aria-label="t('log.actions.filter_to_label')"
      />
    </span>
    <span
      v-if="filter.resource.value"
      class="inline-flex h-7 items-center gap-1.5 rounded-full bg-primary-soft pr-1.5 pl-2.5 text-[12.5px] font-semibold text-on-primary-soft"
    >
      {{ filter.resource.value }}<template v-if="filter.resourceId.value"> #{{ filter.resourceId.value }}</template>
      <button
        type="button"
        class="ui-ring grid size-5 place-items-center rounded-full border-0 bg-transparent p-0 text-inherit hover:bg-bg"
        :aria-label="t('log.actions.filter_resource_clear')"
        @click="clearResource()"
      >
        <UiIcon name="close" class="size-3.5" />
      </button>
    </span>
  </div>
</template>
