<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Nom et texte de la requête, barre d'exécution et d'enregistrement
 */
import { ref, useId } from 'vue';
import { UiAlert, UiButton, UiCodeEditor, UiField, UiForm, UiInput } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { isMac } from '@/vue/Composables/Global/isMac';
import type { SqlQueryEditor } from '@/vue/Composables/Admin/SqlManager/useSqlQueryEditor';

const props = defineProps<{ editor: SqlQueryEditor }>();

const { t } = useAdminContext();
const formId = `sql-query-${useId()}`;
const modifier = isMac() ? '⌘' : 'Ctrl';
const code = ref<InstanceType<typeof UiCodeEditor> | null>(null);

defineExpose({
  /** Insère un nom de table ou de colonne au curseur */
  insert(name: string): void {
    code.value?.insert(name);
  },
});

const data = props.editor.resource.data;
</script>

<template>
  <UiForm v-if="data" :id="formId" :errors="editor.resource.errors" class="flex flex-col gap-4" @submit="editor.save()">
    <UiAlert v-if="editor.resource.conflict.value" variant="warning" :title="t('admin_app.resource.conflict_title')">
      {{ t('admin_app.resource.conflict_text') }}
    </UiAlert>
    <UiField
      name="name"
      :label="t('sql_manager.editor.name')"
      :help="editor.saved.value ? undefined : t('sql_manager.editor.name_help')"
    >
      <UiInput v-model="data.name" :maxlength="255" />
    </UiField>
    <UiField name="query" :label="t('sql_manager.editor.query')" :help="t('sql_manager.editor.query_help')">
      <UiCodeEditor
        ref="code"
        v-model="data.query"
        :dialect="editor.schema.value?.platform"
        :tables="editor.schema.value?.tables"
        placeholder="SELECT …"
        @run="editor.run()"
      />
    </UiField>
    <div class="flex flex-wrap items-center gap-2">
      <UiButton variant="primary" icon="play" :loading="editor.running.value" @click="editor.run()">
        {{ t('sql_manager.editor.run') }}
      </UiButton>
      <span class="text-[13px] text-fg-subtle">
        <kbd class="rounded-sm border border-line bg-surface px-1.5 font-sans">{{ modifier }}</kbd>
        +
        <kbd class="rounded-sm border border-line bg-surface px-1.5 font-sans">{{
          t('sql_manager.editor.enter_key')
        }}</kbd>
      </span>
      <span class="ml-auto inline-flex items-center gap-1.5 text-[13px] text-fg-subtle" role="status">
        <template v-if="editor.dirty.value">
          <span class="size-2 rounded-full bg-warning" aria-hidden="true" />
          {{ t('admin_app.screen.form_dirty') }}
        </template>
      </span>
      <UiButton v-if="editor.canSave.value" type="submit" icon="check" :loading="editor.resource.saving.value">
        {{ t('sql_manager.editor.save') }}
      </UiButton>
    </div>
  </UiForm>
</template>
