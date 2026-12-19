<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Auteur et dates d'une requête enregistrée, activation et suppression
 */
import { computed } from 'vue';
import { UiButton, UiSwitch } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { formatDateTime } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { SqlQueryEditor } from '@/vue/Composables/Admin/SqlManager/useSqlQueryEditor';

const props = defineProps<{ editor: SqlQueryEditor }>();

const { t, bootstrap } = useAdminContext();
const locale = bootstrap.locale;
const item = computed(() => props.editor.resource.data.value);
const enabled = computed({
  get: () => item.value?.disabled === false,
  set: () => void props.editor.toggle(),
});
</script>

<template>
  <div v-if="item" class="flex flex-col gap-4">
    <dl class="m-0 grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-[13.5px]">
      <dt class="text-fg-muted">{{ t('sql_manager.editor.author') }}</dt>
      <dd class="m-0">{{ item.author?.login ?? t('sql_manager.editor.author_deleted') }}</dd>
      <dt class="text-fg-muted">{{ t('sql_manager.editor.created_at') }}</dt>
      <dd class="m-0">{{ formatDateTime(item.createdAt, locale) }}</dd>
      <dt class="text-fg-muted">{{ t('sql_manager.editor.updated_at') }}</dt>
      <dd class="m-0">{{ formatDateTime(item.updatedAt, locale) }}</dd>
    </dl>
    <UiSwitch
      v-model="enabled"
      :label="t('sql_manager.editor.enabled')"
      :description="t('sql_manager.editor.enabled_help')"
      :disabled="!editor.canToggle.value"
    />
    <UiButton v-if="editor.canDelete.value" variant="danger-soft" size="sm" icon="trash" @click="editor.remove()">
      {{ t('sql_manager.editor.delete') }}
    </UiButton>
  </div>
</template>
