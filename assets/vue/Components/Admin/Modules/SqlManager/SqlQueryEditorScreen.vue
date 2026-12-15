<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Éditeur d'une requête : requête et résultat à gauche, informations et tables de la base à droite
 */
import { computed, ref } from 'vue';
import { AdminPageHeader, UiEmptyState } from '@ui';
import SqlQueryFacts from '@admin/Modules/SqlManager/SqlQueryFacts.vue';
import SqlQueryForm from '@admin/Modules/SqlManager/SqlQueryForm.vue';
import SqlResultPanel from '@admin/Modules/SqlManager/SqlResultPanel.vue';
import SqlSchemaPanel from '@admin/Modules/SqlManager/SqlSchemaPanel.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useSqlQueryEditor } from '@/vue/Composables/Admin/SqlManager/useSqlQueryEditor';
import { usePageTitle } from '@/vue/Composables/Admin/usePageTitle';

const props = defineProps<{ id: string | null }>();

const { t } = useAdminContext();
const editor = useSqlQueryEditor(props.id);
const form = ref<InstanceType<typeof SqlQueryForm> | null>(null);
const title = computed(() =>
  editor.saved.value ? (editor.resource.data.value?.name ?? '') : t('sql_manager.editor.title_new')
);

usePageTitle(() => ({ title: title.value, icon: 'code' }));
</script>

<template>
  <UiEmptyState
    v-if="editor.missing.value"
    :title="t('sql_manager.editor.missing')"
    :text="t('sql_manager.editor.missing_text')"
  />
  <template v-else>
    <AdminPageHeader
      :title="title"
      :description="
        editor.saved.value
          ? editor.resource.data.value?.disabled
            ? t('sql_manager.editor.description_disabled')
            : t('sql_manager.editor.description_saved')
          : t('sql_manager.editor.description_new')
      "
      icon="code"
    />
    <div class="grid grid-cols-[minmax(0,1fr)_320px] items-start gap-5 max-[1100px]:grid-cols-1">
      <div class="flex min-w-0 flex-col gap-5">
        <section
          class="rounded-lg border border-line bg-bg p-5 shadow-panel"
          :aria-label="t('sql_manager.editor.query')"
        >
          <SqlQueryForm ref="form" :editor="editor" />
        </section>
        <div class="rounded-lg border border-line bg-bg p-5 shadow-panel">
          <SqlResultPanel
            :result="editor.result.value"
            :error="editor.runError.value"
            :running="editor.running.value"
          />
        </div>
      </div>
      <aside class="flex flex-col gap-5">
        <section
          v-if="editor.saved.value"
          class="rounded-lg border border-line bg-bg p-5 shadow-panel"
          :aria-label="t('sql_manager.editor.facts')"
        >
          <SqlQueryFacts :editor="editor" />
        </section>
        <div class="rounded-lg border border-line bg-bg p-5 shadow-panel">
          <SqlSchemaPanel
            :tables="editor.schema.value?.tables ?? []"
            :loading="editor.schema.value === null"
            @insert="form?.insert($event)"
          />
        </div>
      </aside>
    </div>
  </template>
</template>
