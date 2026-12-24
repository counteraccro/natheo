<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rendu Natheo-Atelier de l'éditeur d'une requête, dans le volet à côté de la liste : requête et tables côte à
 * côte, résultat sur toute la largeur
 */
import { computed, ref } from 'vue';
import { UiAlert, UiButton, UiEmptyState } from '@ui';
import SqlQueryForm from '@admin/Modules/SqlManager/SqlQueryForm.vue';
import SqlResultPanel from '@admin/Modules/SqlManager/SqlResultPanel.vue';
import SqlSchemaPanel from '@admin/Modules/SqlManager/SqlSchemaPanel.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useSqlQueryEditor } from '@/vue/Composables/Admin/SqlManager/useSqlQueryEditor';
import { formatDateTime } from '@/vue/Composables/Admin/Screen/screenFormat';
import { usePageTitle } from '@/vue/Composables/Admin/usePageTitle';

const props = defineProps<{ id: string | null }>();

const { t, bootstrap } = useAdminContext();
const locale = bootstrap.locale;
const editor = useSqlQueryEditor(props.id);
const form = ref<InstanceType<typeof SqlQueryForm> | null>(null);
const item = computed(() => editor.resource.data.value);
const title = computed(() => (editor.saved.value ? (item.value?.name ?? '') : t('sql_manager.editor.title_new')));

usePageTitle(() => ({ title: title.value, icon: 'code' }));
</script>

<template>
  <div class="px-10 pt-[26px] pb-20 max-md:p-5">
    <UiEmptyState
      v-if="editor.missing.value"
      :title="t('sql_manager.editor.missing')"
      :text="t('sql_manager.editor.missing_text')"
    />
    <template v-else>
      <div class="flex flex-wrap items-start gap-4 pb-5">
        <div class="min-w-0 flex-1 basis-[280px]">
          <h1 class="m-0 text-[22px] leading-tight font-[650] tracking-[-0.01em]">{{ title }}</h1>
          <p class="m-0 mt-1.5 text-fg-muted">
            <template v-if="editor.saved.value && item">
              {{
                t('sql_manager.editor.byline', {
                  author: item.author?.login ?? t('sql_manager.editor.author_deleted'),
                  date: formatDateTime(item.updatedAt, locale),
                })
              }}
            </template>
            <template v-else>{{ t('sql_manager.editor.description_new') }}</template>
          </p>
        </div>
        <div v-if="editor.saved.value && item" class="flex flex-wrap gap-2">
          <UiButton
            v-if="editor.canToggle.value"
            size="sm"
            :icon="item.disabled ? 'check-circle' : 'ban'"
            @click="editor.toggle()"
          >
            {{ item.disabled ? t('sql_manager.editor.enable') : t('sql_manager.editor.disable') }}
          </UiButton>
          <UiButton v-if="editor.canDelete.value" size="sm" variant="danger-soft" icon="trash" @click="editor.remove()">
            {{ t('sql_manager.editor.delete') }}
          </UiButton>
        </div>
      </div>
      <UiAlert v-if="item?.disabled" class="mb-4">{{ t('sql_manager.editor.disabled_note') }}</UiAlert>
      <div class="grid grid-cols-[minmax(0,1fr)_280px] items-start gap-6 max-[1200px]:grid-cols-1">
        <SqlQueryForm ref="form" :editor="editor" />
        <SqlSchemaPanel
          :tables="editor.schema.value?.tables ?? []"
          :loading="editor.schema.value === null"
          @insert="form?.insert($event)"
        />
      </div>
      <div class="mt-6 border-t border-line pt-5">
        <SqlResultPanel :result="editor.result.value" :error="editor.runError.value" :running="editor.running.value" />
      </div>
    </template>
  </div>
</template>
