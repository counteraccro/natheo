<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Colonnes d'une table : type, valeur nulle acceptée, valeur par défaut et index
 */
import { computed } from 'vue';
import { UiBadge, UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { formatSize } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { AdminDatabaseTable, AdminDatabaseTableDetail } from '@/ts/Admin/Api/AdminDatabase.type';

const props = defineProps<{
  detail: AdminDatabaseTableDetail | null;
  summary: AdminDatabaseTable | null;
  loading: boolean;
  /** Titre en h1, quand la table occupe le volet */
  headline?: boolean;
}>();

const { t, bootstrap } = useAdminContext();
const facts = computed(() =>
  props.detail && props.summary
    ? [
        t('database_manager.tables.column_count', { count: props.detail.columns.length }),
        t('database_manager.tables.row_count', { count: props.summary.rowCount }),
        formatSize(props.summary.size, bootstrap.locale),
      ].join(' · ')
    : ''
);
const keyLabel = (key: 'primary' | 'unique' | 'index'): string =>
  ({
    primary: t('database_manager.tables.key_primary'),
    unique: t('database_manager.tables.key_unique'),
    index: t('database_manager.tables.key_index'),
  })[key];
</script>

<template>
  <div v-if="loading" class="py-10 text-center text-fg-muted" aria-busy="true">
    {{ t('database_manager.tables.loading') }}
  </div>
  <div v-else-if="!detail" class="flex flex-col items-center gap-2 py-10 text-center text-fg-muted">
    <UiIcon name="table" class="size-6" />
    <p class="m-0">{{ t('database_manager.tables.choose') }}</p>
  </div>
  <section
    v-else
    class="flex flex-col gap-3"
    :aria-label="t('database_manager.tables.columns_of', { name: detail.name })"
  >
    <div>
      <component
        :is="headline ? 'h1' : 'h2'"
        class="m-0 font-mono font-[650]"
        :class="headline ? 'text-[22px]' : 'text-[15px]'"
      >
        {{ detail.name }}
      </component>
      <p class="m-0 mt-1 text-[13px] text-fg-muted tabular-nums">{{ facts }}</p>
    </div>
    <ul class="m-0 flex list-none flex-col p-0">
      <li v-for="column in detail.columns" :key="column.name" class="border-b border-line py-2.5 last:border-b-0">
        <span class="flex flex-wrap items-center gap-2">
          <b class="font-mono text-[13.5px] font-semibold">{{ column.name }}</b>
          <UiBadge v-if="column.key" :tone="column.key === 'primary' ? 'primary' : 'neutral'" :dot="false">
            {{ keyLabel(column.key) }}
          </UiBadge>
        </span>
        <small class="mt-0.5 block text-[12.5px] text-fg-muted">
          <code class="font-mono">{{ column.type }}</code>
          · {{ column.nullable ? t('database_manager.tables.nullable') : t('database_manager.tables.required') }}
          <template v-if="column.default !== null">
            · {{ t('database_manager.tables.default') }} <code class="font-mono">{{ column.default }}</code>
          </template>
        </small>
      </li>
    </ul>
  </section>
</template>
