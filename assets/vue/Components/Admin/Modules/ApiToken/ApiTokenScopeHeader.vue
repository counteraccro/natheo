<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Bandeau au-dessus de la liste des tokens : choix du type listé, toujours renseigné, et ce que permet ce type
 */
import { computed, watchEffect } from 'vue';
import { UiIcon, UiSegmentedControl } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { API_TOKEN_SCOPES, scopeOf } from '@admin/Modules/ApiToken/apiTokenTypes';
import type { CollectionScreenState } from '@/ts/Admin/Screen/CollectionScreen.type';
import type { AdminApiToken } from '@/ts/Admin/Api/AdminApiToken.type';

const props = defineProps<{ screen: CollectionScreenState<AdminApiToken> }>();

const { t } = useAdminContext();
const scope = props.screen.filter.scope;
const options = API_TOKEN_SCOPES.map((option) => ({ value: option.value, label: t(option.label) }));
const current = computed(() => API_TOKEN_SCOPES.find((option) => option.value === scopeOf(scope.value)));

watchEffect(() => {
  if (scopeOf(scope.value) === null) scope.value = 'public';
});
</script>

<template>
  <div class="mb-4 flex flex-wrap items-center gap-x-4 gap-y-2">
    <UiSegmentedControl
      :model-value="scope"
      :options="options"
      :label="t('api_token.collection.scope_label')"
      @update:model-value="(value) => (scope = String(value))"
    />
    <p v-if="current" class="m-0 flex min-w-[220px] flex-1 items-center gap-2 text-[13px] text-fg-muted">
      <UiIcon name="info" class="size-4 shrink-0 text-fg-subtle" />
      {{ t(current.description) }}
    </p>
  </div>
</template>
