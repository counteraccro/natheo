<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tables et colonnes de la base, filtrées par une recherche ; un clic insère le nom dans la requête
 */
import { computed, reactive, ref, useId } from 'vue';
import { UiIcon, UiInput } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { CodeEditorTable } from '@ui';

const props = defineProps<{ tables: CodeEditorTable[]; loading?: boolean }>();
const emit = defineEmits<{ insert: [name: string] }>();

const { t } = useAdminContext();
const uid = useId();
const term = ref('');
const expanded = reactive(new Set<string>());

const needle = computed(() => term.value.trim().toLowerCase());
const visible = computed(() =>
  props.tables
    .map((table) => {
      const tableMatch = needle.value === '' || table.name.toLowerCase().includes(needle.value);
      const columns = tableMatch
        ? table.columns
        : table.columns.filter((column) => column.name.toLowerCase().includes(needle.value));
      return { table, columns, open: expanded.has(table.name) || (!tableMatch && columns.length > 0) };
    })
    .filter((entry) => entry.columns.length > 0 || entry.table.name.toLowerCase().includes(needle.value))
);

const toggle = (name: string): void => {
  if (expanded.has(name)) expanded.delete(name);
  else expanded.add(name);
};
</script>

<template>
  <section class="flex min-h-0 flex-col gap-2.5" :aria-labelledby="`sql-schema-${uid}`">
    <h2 :id="`sql-schema-${uid}`" class="m-0 text-[15px] font-[650]">{{ t('sql_manager.schema.title') }}</h2>
    <UiInput
      v-model="term"
      type="search"
      :placeholder="t('sql_manager.schema.search')"
      :aria-label="t('sql_manager.schema.search')"
    />
    <p class="m-0 text-[13px] text-fg-subtle">{{ t('sql_manager.schema.help') }}</p>
    <p v-if="loading" class="m-0 text-[13px] text-fg-muted" aria-busy="true">{{ t('sql_manager.schema.loading') }}</p>
    <ul v-else class="m-0 max-h-[460px] list-none overflow-auto p-0 font-mono text-[13px]">
      <li v-for="entry in visible" :key="entry.table.name">
        <div class="flex items-center gap-1">
          <button
            type="button"
            class="flex min-w-0 flex-1 items-baseline gap-2 rounded-sm px-2 py-1 text-left hover:bg-surface"
            :title="t('sql_manager.schema.insert', { name: entry.table.name })"
            @click="emit('insert', entry.table.name)"
          >
            <span class="truncate font-semibold text-fg">{{ entry.table.name }}</span>
            <small class="ml-auto shrink-0 font-sans text-fg-subtle">
              {{ t('sql_manager.schema.column_count', { count: entry.table.columns.length }) }}
            </small>
          </button>
          <button
            type="button"
            class="grid size-7 shrink-0 place-items-center rounded-sm text-fg-muted hover:bg-surface"
            :aria-expanded="entry.open"
            :aria-controls="`sql-cols-${uid}-${entry.table.name}`"
            :aria-label="t('sql_manager.schema.columns_of', { name: entry.table.name })"
            @click="toggle(entry.table.name)"
          >
            <UiIcon name="chevron-down" class="size-4 transition-transform" :class="{ 'rotate-180': entry.open }" />
          </button>
        </div>
        <ul
          v-if="entry.open"
          :id="`sql-cols-${uid}-${entry.table.name}`"
          class="m-0 mb-1 ml-3 list-none border-l border-line p-0 pl-2"
        >
          <li v-for="column in entry.columns" :key="column.name">
            <button
              type="button"
              class="flex w-full min-w-0 items-baseline gap-2 rounded-sm px-2 py-0.5 text-left hover:bg-surface"
              :title="t('sql_manager.schema.insert', { name: column.name })"
              @click="emit('insert', column.name)"
            >
              <span class="truncate text-fg">{{ column.name }}</span>
              <small class="ml-auto shrink-0 truncate text-fg-subtle">{{ column.type }}</small>
            </button>
          </li>
        </ul>
      </li>
    </ul>
    <p v-if="!loading && visible.length === 0" class="m-0 text-[13px] text-fg-muted">
      {{ t('sql_manager.schema.empty') }}
    </p>
  </section>
</template>
