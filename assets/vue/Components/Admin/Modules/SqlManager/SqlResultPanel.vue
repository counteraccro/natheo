<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Résultat de l'exécution : lignes de la requête, refus ou erreur de la base, limite de 500 lignes atteinte
 */
import { useId } from 'vue';
import { UiAlert, UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdminSqlQueryExecution } from '@/ts/Admin/Api/AdminSqlQuery.type';

defineProps<{ result: AdminSqlQueryExecution | null; error: string | null; running: boolean }>();

const { t } = useAdminContext();
const uid = useId();
</script>

<template>
  <section class="flex min-w-0 flex-col gap-3" :aria-labelledby="`sql-result-${uid}`" :aria-busy="running">
    <div class="flex flex-wrap items-baseline gap-x-4 gap-y-1">
      <h2 :id="`sql-result-${uid}`" class="m-0 text-[15px] font-[650]">{{ t('sql_manager.result.title') }}</h2>
      <ul v-if="result && !running" class="m-0 flex list-none gap-3 p-0 text-[13px] text-fg-muted tabular-nums">
        <li>{{ t('sql_manager.result.rows', { count: result.rowCount }) }}</li>
        <li>{{ t('sql_manager.result.columns', { count: result.columns.length }) }}</li>
        <li>{{ t('sql_manager.result.duration', { duration: result.duration }) }}</li>
      </ul>
    </div>

    <p v-if="running" class="m-0 flex items-center gap-2 py-8 text-fg-muted" role="status">
      <span class="size-4 animate-spin rounded-full border-2 border-line border-t-primary" aria-hidden="true" />
      {{ t('sql_manager.result.running') }}
    </p>
    <UiAlert v-else-if="error" variant="danger" :title="t('sql_manager.result.error')">
      <pre class="m-0 font-mono text-[12.5px] break-words whitespace-pre-wrap">{{ error }}</pre>
    </UiAlert>
    <div v-else-if="!result" class="flex flex-col items-center gap-2 py-8 text-center text-fg-muted">
      <UiIcon name="table" class="size-6" />
      <p class="m-0">{{ t('sql_manager.result.empty') }}</p>
    </div>
    <template v-else>
      <UiAlert v-if="result.truncated" variant="warning">{{ t('sql_manager.result.truncated') }}</UiAlert>
      <p v-if="result.rowCount === 0" class="m-0 py-6 text-center text-fg-muted">
        {{ t('sql_manager.result.no_rows') }}
      </p>
      <div
        v-else
        class="max-h-[520px] overflow-auto rounded-md border border-line"
        tabindex="0"
        role="region"
        :aria-label="t('sql_manager.result.table')"
      >
        <table class="w-full border-collapse font-mono text-[12.5px]">
          <thead class="sticky top-0 bg-surface">
            <tr>
              <th
                scope="col"
                class="border-b border-line px-2.5 py-2 text-right font-sans font-semibold text-fg-subtle"
              >
                <span class="sr-only">{{ t('sql_manager.result.line') }}</span
                >#
              </th>
              <th
                v-for="(column, index) in result.columns"
                :key="index"
                scope="col"
                class="border-b border-line px-2.5 py-2 text-left font-sans font-semibold whitespace-nowrap"
              >
                {{ column }}
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, index) in result.rows" :key="index" class="border-b border-line last:border-b-0">
              <td class="px-2.5 py-1.5 text-right text-fg-subtle tabular-nums">{{ index + 1 }}</td>
              <td
                v-for="(value, column) in row"
                :key="column"
                class="max-w-[320px] truncate px-2.5 py-1.5"
                :class="value === null ? 'text-fg-subtle italic' : 'text-fg'"
                :title="value ?? undefined"
              >
                {{ value ?? 'NULL' }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>
  </section>
</template>
