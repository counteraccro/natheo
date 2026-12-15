<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Base de données : totaux, onglet des tables (liste et colonnes de la table ouverte) et onglet des sauvegardes
 */
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import { AdminPageHeader, UiButton, UiIcon, UiInput, UiTabs } from '@ui';
import DatabaseBackupDialog from '@admin/Modules/Database/DatabaseBackupDialog.vue';
import DatabaseTableDetail from '@admin/Modules/Database/DatabaseTableDetail.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useDatabaseScreen, type DatabaseTab } from '@/vue/Composables/Admin/Database/useDatabaseScreen';
import { formatDateTime, formatSize } from '@/vue/Composables/Admin/Screen/screenFormat';
import { usePageTitle } from '@/vue/Composables/Admin/usePageTitle';

const props = defineProps<{ tab: DatabaseTab }>();

const { t, bootstrap } = useAdminContext();
const router = useRouter();
const screen = useDatabaseScreen();
const dialog = ref(false);
const locale = bootstrap.locale;

const active = computed({
  get: () => props.tab,
  set: (tab: string) =>
    void router.push({ name: tab === 'backups' ? 'database_manager_backups' : 'database_manager_index' }),
});
const tabs = computed(() => [
  {
    id: 'tables',
    label: t('database_manager.tabs.tables', { count: screen.tables.value.length }),
    icon: 'table' as const,
  },
  ...(screen.rights.backups
    ? [
        {
          id: 'backups',
          label: t('database_manager.tabs.backups', { count: screen.backups.value.length }),
          icon: 'archive' as const,
        },
      ]
    : []),
]);
const summary = computed(() => screen.tables.value.find((table) => table.name === screen.selected.value) ?? null);

usePageTitle(() => ({ title: t('database_manager.screen.title'), icon: 'database' }));
</script>

<template>
  <AdminPageHeader
    :title="t('database_manager.screen.title')"
    :description="t('database_manager.screen.description')"
    icon="database"
  >
    <template v-if="tab === 'backups' && screen.rights.create" #actions>
      <UiButton variant="primary" icon="plus" @click="dialog = true">{{ t('database_manager.backups.new') }}</UiButton>
    </template>
  </AdminPageHeader>

  <dl class="m-0 grid grid-cols-3 gap-4 max-md:grid-cols-1">
    <div class="rounded-lg border border-line bg-bg px-5 py-4 shadow-panel">
      <dt class="flex items-center gap-2 text-[13px] text-fg-muted">
        <UiIcon name="table" class="size-4" />{{ t('database_manager.totals.tables') }}
      </dt>
      <dd class="m-0 mt-1 text-[22px] font-bold tabular-nums">
        {{ screen.tables.value.length.toLocaleString(locale) }}
      </dd>
    </div>
    <div class="rounded-lg border border-line bg-bg px-5 py-4 shadow-panel">
      <dt class="flex items-center gap-2 text-[13px] text-fg-muted">
        <UiIcon name="list" class="size-4" />{{ t('database_manager.totals.rows') }}
      </dt>
      <dd class="m-0 mt-1 text-[22px] font-bold tabular-nums">{{ screen.totals.value.rows.toLocaleString(locale) }}</dd>
    </div>
    <div class="rounded-lg border border-line bg-bg px-5 py-4 shadow-panel">
      <dt class="flex items-center gap-2 text-[13px] text-fg-muted">
        <UiIcon name="database" class="size-4" />{{ t('database_manager.totals.size') }}
      </dt>
      <dd class="m-0 mt-1 text-[22px] font-bold tabular-nums">{{ formatSize(screen.totals.value.size, locale) }}</dd>
    </div>
  </dl>

  <UiTabs v-model="active" :tabs="tabs" :label="t('database_manager.screen.title')">
    <template #tables>
      <div class="grid grid-cols-[minmax(0,1fr)_400px] items-start gap-5 max-[1100px]:grid-cols-1">
        <section
          class="min-w-0 rounded-lg border border-line bg-bg shadow-panel"
          :aria-label="t('database_manager.tabs.tables_label')"
        >
          <div class="flex items-center gap-3 border-b border-line p-3.5">
            <UiInput
              v-model="screen.term.value"
              type="search"
              class="max-w-[320px]"
              :aria-label="t('database_manager.tables.search')"
              :placeholder="t('database_manager.tables.search')"
            />
            <span class="ml-auto text-[13px] text-fg-subtle tabular-nums">
              {{ t('database_manager.tables.table_count', { count: screen.visibleTables.value.length }) }}
            </span>
          </div>
          <p v-if="screen.loadingTables.value" class="m-0 p-8 text-center text-fg-muted" aria-busy="true">
            {{ t('database_manager.tables.loading') }}
          </p>
          <table v-else-if="screen.visibleTables.value.length" class="w-full border-collapse text-[14px]">
            <thead>
              <tr class="text-left text-[13px] text-fg-muted">
                <th scope="col" class="border-b border-line px-4 py-2.5 font-semibold">
                  {{ t('database_manager.tables.column_name') }}
                </th>
                <th scope="col" class="border-b border-line px-4 py-2.5 text-right font-semibold">
                  {{ t('database_manager.tables.column_rows') }}
                </th>
                <th scope="col" class="border-b border-line px-4 py-2.5 text-right font-semibold">
                  {{ t('database_manager.tables.column_size') }}
                </th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="table in screen.visibleTables.value"
                :key="table.name"
                class="relative border-b border-line transition-colors duration-100 last:border-b-0"
                :class="
                  screen.selected.value === table.name
                    ? 'bg-primary-soft'
                    : screen.rights.detail && 'hover:bg-[color-mix(in_srgb,var(--surface)_55%,transparent)]'
                "
              >
                <td
                  class="px-4 py-2"
                  :class="{ 'shadow-[inset_3px_0_0_var(--primary)]': screen.selected.value === table.name }"
                >
                  <!-- La zone cliquable du bouton couvre toute la ligne -->
                  <button
                    v-if="screen.rights.detail"
                    type="button"
                    class="cursor-pointer border-0 bg-transparent p-0 font-mono font-semibold text-fg after:absolute after:inset-0 after:content-[''] focus-visible:outline-none focus-visible:after:shadow-[inset_0_0_0_2px_var(--focus)]"
                    :aria-pressed="screen.selected.value === table.name"
                    @click="screen.select(table.name)"
                  >
                    {{ table.name }}
                  </button>
                  <span v-else class="font-mono font-semibold">{{ table.name }}</span>
                </td>
                <td class="px-4 py-2 text-right tabular-nums">{{ table.rowCount.toLocaleString(locale) }}</td>
                <td class="px-4 py-2 text-right tabular-nums">{{ formatSize(table.size, locale) }}</td>
              </tr>
            </tbody>
          </table>
          <p v-else class="m-0 p-8 text-center text-fg-muted">{{ t('database_manager.tables.empty') }}</p>
        </section>
        <div class="sticky top-20 rounded-lg border border-line bg-bg p-5 shadow-panel max-[1100px]:static">
          <DatabaseTableDetail :detail="screen.detail.value" :summary="summary" :loading="screen.loadingDetail.value" />
        </div>
      </div>
    </template>
    <template #backups>
      <section
        class="rounded-lg border border-line bg-bg shadow-panel"
        :aria-label="t('database_manager.tabs.backups_label')"
      >
        <div class="p-4">
          <p class="m-0 text-[13.5px] text-fg-muted">{{ t('database_manager.backups.note') }}</p>
        </div>
        <p v-if="screen.loadingBackups.value" class="m-0 p-8 text-center text-fg-muted" aria-busy="true">
          {{ t('database_manager.backups.loading') }}
        </p>
        <table v-else-if="screen.backups.value.length" class="w-full border-collapse text-[14px]">
          <thead>
            <tr class="text-left text-[13px] text-fg-muted">
              <th scope="col" class="border-y border-line px-4 py-2.5 font-semibold">
                {{ t('database_manager.backups.column_file') }}
              </th>
              <th scope="col" class="border-y border-line px-4 py-2.5 text-right font-semibold">
                {{ t('database_manager.backups.column_size') }}
              </th>
              <th scope="col" class="border-y border-line px-4 py-2.5 font-semibold max-md:hidden">
                {{ t('database_manager.backups.column_created_at') }}
              </th>
              <th scope="col" class="border-y border-line px-4 py-2.5">
                <span class="sr-only">{{ t('database_manager.backups.column_actions') }}</span>
              </th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="backup in screen.backups.value"
              :key="backup.id"
              class="border-b border-line last:border-b-0"
              :class="{ 'bg-success-soft': screen.highlight.value === backup.id }"
            >
              <td class="px-4 py-2">
                <span class="font-mono">{{ backup.id }}</span>
                <span v-if="screen.highlight.value === backup.id" class="ml-2 text-[13px] font-semibold text-success">
                  {{ t('database_manager.backups.ready') }}
                </span>
              </td>
              <td class="px-4 py-2 text-right tabular-nums">{{ formatSize(backup.size, locale) }}</td>
              <td class="px-4 py-2 text-fg-muted max-md:hidden">{{ formatDateTime(backup.createdAt, locale) }}</td>
              <td class="px-4 py-2">
                <span class="flex justify-end gap-1">
                  <UiButton
                    v-if="screen.rights.download"
                    variant="ghost"
                    size="sm"
                    icon="download"
                    :aria-label="t('database_manager.backups.download', { name: backup.id })"
                    @click="screen.download(backup.id)"
                  />
                  <UiButton
                    v-if="screen.rights.remove"
                    variant="ghost"
                    size="sm"
                    icon="trash"
                    :aria-label="t('database_manager.backups.delete', { name: backup.id })"
                    @click="screen.remove(backup.id)"
                  />
                </span>
              </td>
            </tr>
          </tbody>
        </table>
        <p v-else class="m-0 px-4 pb-8 text-center text-fg-muted">{{ t('database_manager.backups.empty') }}</p>
      </section>
    </template>
  </UiTabs>
  <DatabaseBackupDialog v-model:open="dialog" :screen="screen" />
</template>
