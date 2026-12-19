<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Création d'une sauvegarde : toutes les tables ou une sélection, contenu, nom du fichier
 */
import { computed, ref, watch } from 'vue';
import {
  UiAlert,
  UiButton,
  UiCheckbox,
  UiDialog,
  UiErrorSummary,
  UiField,
  UiForm,
  UiInput,
  UiSegmentedControl,
  useFormErrors,
} from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { DatabaseScreen } from '@/vue/Composables/Admin/Database/useDatabaseScreen';
import type { AdminDatabaseBackupContent } from '@/ts/Admin/Api/AdminDatabase.type';

const props = defineProps<{ screen: DatabaseScreen }>();
const open = defineModel<boolean>('open', { default: false });

const { t } = useAdminContext();
const errors = useFormErrors();
const scope = ref<'all' | 'selection'>('all');
const content = ref<AdminDatabaseBackupContent>('all');
const name = ref('');
const picked = ref<string[]>([]);
const term = ref('');
const sending = ref(false);

watch(open, (value) => {
  if (!value) return;
  scope.value = 'all';
  content.value = 'all';
  name.value = '';
  picked.value = [];
  term.value = '';
  errors.clearAll();
});

const choices = computed(() => {
  const needle = term.value.trim().toLowerCase();
  return props.screen.tables.value.filter((table) => needle === '' || table.name.toLowerCase().includes(needle));
});
const togglePick = (table: string, value: boolean): void => {
  picked.value = value ? [...picked.value, table] : picked.value.filter((name) => name !== table);
};
const empty = computed(() => scope.value === 'selection' && picked.value.length === 0);

const submit = async (): Promise<void> => {
  if (empty.value) return;
  sending.value = true;
  const violations = await props.screen.create({
    tables: scope.value === 'all' ? [] : picked.value,
    content: content.value,
    name: name.value,
  });
  sending.value = false;
  if (violations === null) return;
  if (violations.length > 0) errors.set(violations);
  else open.value = false;
};
</script>

<template>
  <UiDialog v-model:open="open" :title="t('database_manager.backup_dialog.title')" size="lg">
    <UiForm id="database-backup-form" :errors="errors" class="flex flex-col gap-5" @submit="submit">
      <UiErrorSummary />
      <UiAlert>{{ t('database_manager.backups.note') }}</UiAlert>
      <UiField :label="t('database_manager.backup_dialog.scope')">
        <UiSegmentedControl
          v-model="scope"
          :options="[
            { value: 'all', label: t('database_manager.backup_dialog.scope_all') },
            { value: 'selection', label: t('database_manager.backup_dialog.scope_selection') },
          ]"
        />
      </UiField>
      <fieldset v-if="scope === 'selection'" class="m-0 flex flex-col gap-2 border-0 p-0">
        <legend class="mb-2 font-semibold">
          {{ t('database_manager.backup_dialog.tables', { count: picked.length }) }}
        </legend>
        <UiInput
          v-model="term"
          type="search"
          :aria-label="t('database_manager.tables.search')"
          :placeholder="t('database_manager.tables.search')"
        />
        <div
          class="grid max-h-[240px] grid-cols-2 gap-x-4 gap-y-1 overflow-auto rounded-md border border-line p-3 max-md:grid-cols-1"
        >
          <UiCheckbox
            v-for="table in choices"
            :key="table.name"
            :model-value="picked.includes(table.name)"
            :label="table.name"
            class="font-mono"
            @update:model-value="togglePick(table.name, $event)"
          />
        </div>
        <p v-if="empty" class="m-0 text-[13px] text-fg-muted">{{ t('database_manager.backup_dialog.tables_empty') }}</p>
      </fieldset>
      <UiField name="content" :label="t('database_manager.backup_dialog.content')">
        <UiSegmentedControl
          v-model="content"
          :options="[
            { value: 'all', label: t('database_manager.backup_dialog.content_all') },
            { value: 'structure', label: t('database_manager.backup_dialog.content_structure') },
            { value: 'data', label: t('database_manager.backup_dialog.content_data') },
          ]"
        />
      </UiField>
      <UiField
        name="name"
        :label="t('database_manager.backup_dialog.name')"
        :help="t('database_manager.backup_dialog.name_help')"
      >
        <UiInput v-model="name" :maxlength="100" placeholder="file_dump_…" />
      </UiField>
    </UiForm>
    <template #footer>
      <UiButton size="sm" icon="close" @click="open = false">{{ t('database_manager.backup_dialog.cancel') }}</UiButton>
      <UiButton
        size="sm"
        variant="primary"
        icon="database"
        type="submit"
        form="database-backup-form"
        :loading="sending"
        :disabled="empty"
      >
        {{ t('database_manager.backup_dialog.submit') }}
      </UiButton>
    </template>
  </UiDialog>
</template>
