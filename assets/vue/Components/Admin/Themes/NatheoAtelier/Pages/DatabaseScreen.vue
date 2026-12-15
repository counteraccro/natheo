<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rendu Natheo-Atelier de la base de données : tables ou sauvegardes dans la liste de l'établi, table ou
 * sauvegarde ouverte dans le volet
 */
import { computed, ref } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import { UiAlert, UiButton, UiInput, UiSegmentedControl } from '@ui';
import DatabaseBackupDialog from '@admin/Modules/Database/DatabaseBackupDialog.vue';
import DatabaseTableDetail from '@admin/Modules/Database/DatabaseTableDetail.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useDatabaseScreen, type DatabaseTab } from '@/vue/Composables/Admin/Database/useDatabaseScreen';
import { formatDateTime, formatSize } from '@/vue/Composables/Admin/Screen/screenFormat';
import { usePageTitle } from '@/vue/Composables/Admin/usePageTitle';

const props = defineProps<{ tab: DatabaseTab }>();

const { t, bootstrap } = useAdminContext();
const route = useRoute();
const router = useRouter();
const screen = useDatabaseScreen();
const dialog = ref(false);
const locale = bootstrap.locale;

const active = computed({
  get: (): string => props.tab,
  set: (tab: string) =>
    void router.push({ name: tab === 'backups' ? 'database_manager_backups' : 'database_manager_index' }),
});
const summary = computed(() => screen.tables.value.find((table) => table.name === screen.selected.value) ?? null);
const backup = computed(() => screen.backups.value.find((item) => item.id === screen.highlight.value) ?? null);

usePageTitle(() => ({ title: t('database_manager.screen.title'), icon: 'database' }));
</script>

<template>
  <section class="flex min-h-0 flex-col border-r border-line bg-bench" aria-labelledby="atelier-database-title">
    <div class="flex items-center gap-2 pt-4 pr-3.5 pb-2.5 pl-[18px]">
      <h2 id="atelier-database-title" class="m-0 flex-1 text-[15px] font-[650]">
        {{ t('database_manager.screen.title') }}
      </h2>
      <UiButton
        v-if="tab === 'backups' && screen.rights.create"
        variant="primary"
        size="sm"
        icon="plus"
        @click="dialog = true"
      >
        {{ t('database_manager.backups.new_short') }}
      </UiButton>
    </div>
    <div class="flex flex-col gap-2.5 px-3.5 pb-3 pl-[18px]">
      <UiSegmentedControl
        v-if="screen.rights.backups"
        v-model="active"
        :aria-label="t('database_manager.screen.title')"
        :options="[
          { value: 'tables', label: t('database_manager.tabs.tables', { count: screen.tables.value.length }) },
          { value: 'backups', label: t('database_manager.tabs.backups', { count: screen.backups.value.length }) },
        ]"
      />
      <UiInput
        v-if="tab === 'tables'"
        v-model="screen.term.value"
        type="search"
        :aria-label="t('database_manager.tables.search')"
        :placeholder="t('database_manager.tables.search')"
      />
    </div>
    <ul
      v-if="tab === 'tables'"
      class="m-0 min-h-0 flex-1 list-none overflow-auto pt-0 pr-0 pb-3 pl-2"
      :aria-label="t('database_manager.tabs.tables_label')"
    >
      <li
        v-for="table in screen.visibleTables.value"
        :key="table.name"
        class="atelier-row grid-cols-[minmax(0,1fr)]"
        :aria-current="screen.selected.value === table.name ? 'true' : undefined"
      >
        <RouterLink
          :to="{ query: { ...route.query, table: table.name } }"
          class="flex flex-col gap-0.5 text-fg no-underline after:absolute after:inset-0"
          :aria-current="screen.selected.value === table.name ? 'page' : undefined"
        >
          <b class="font-mono font-[650]">{{ table.name }}</b>
          <small class="text-xs text-fg-subtle tabular-nums">
            {{ t('database_manager.tables.row_count', { count: table.rowCount }) }} ·
            {{ formatSize(table.size, locale) }}
          </small>
        </RouterLink>
      </li>
    </ul>
    <ul
      v-else
      class="m-0 min-h-0 flex-1 list-none overflow-auto pt-0 pr-0 pb-3 pl-2"
      :aria-label="t('database_manager.tabs.backups_label')"
    >
      <li
        v-for="item in screen.backups.value"
        :key="item.id"
        class="atelier-row grid-cols-[minmax(0,1fr)]"
        :aria-current="screen.highlight.value === item.id ? 'true' : undefined"
      >
        <RouterLink
          :to="{ query: { ...route.query, backup: item.id } }"
          class="flex flex-col gap-0.5 text-fg no-underline after:absolute after:inset-0"
          :aria-current="screen.highlight.value === item.id ? 'page' : undefined"
        >
          <b class="font-mono font-[650] [overflow-wrap:anywhere]">{{ item.id }}</b>
          <small class="text-xs text-fg-subtle tabular-nums">
            {{ formatSize(item.size, locale) }} · {{ formatDateTime(item.createdAt, locale) }}
          </small>
        </RouterLink>
      </li>
      <li
        v-if="!screen.loadingBackups.value && screen.backups.value.length === 0"
        class="px-3 py-6 text-center text-fg-muted"
      >
        {{ t('database_manager.backups.empty') }}
      </li>
    </ul>
  </section>
  <div class="min-h-0 min-w-0 overflow-auto bg-bg">
    <div class="max-w-[860px] px-10 pt-[26px] pb-20 max-[860px]:px-5">
      <template v-if="tab === 'tables'">
        <DatabaseTableDetail
          v-if="screen.selected.value"
          :detail="screen.detail.value"
          :summary="summary"
          :loading="screen.loadingDetail.value"
          headline
        />
        <p v-else class="m-0 py-16 text-center text-fg-muted">
          {{
            t('database_manager.totals.summary', {
              tables: screen.tables.value.length,
              rows: screen.totals.value.rows,
              size: formatSize(screen.totals.value.size, locale),
            })
          }}
          <br />
          {{ t('database_manager.tables.choose') }}
        </p>
      </template>
      <template v-else>
        <template v-if="backup">
          <h1 class="m-0 font-mono text-[22px] font-[650] [overflow-wrap:anywhere]">{{ backup.id }}</h1>
          <p class="m-0 mt-1.5 text-fg-muted">
            {{
              t('database_manager.backups.byline', {
                size: formatSize(backup.size, locale),
                date: formatDateTime(backup.createdAt, locale),
              })
            }}
          </p>
          <div v-if="screen.rights.download || screen.rights.remove" class="my-5 flex flex-wrap gap-2">
            <UiButton v-if="screen.rights.download" size="sm" icon="download" @click="screen.download(backup.id)">{{
              t('database_manager.backups.download_button')
            }}</UiButton>
            <UiButton
              v-if="screen.rights.remove"
              size="sm"
              variant="danger-soft"
              icon="trash"
              @click="screen.remove(backup.id)"
            >
              {{ t('database_manager.backups.delete_button') }}
            </UiButton>
          </div>
        </template>
        <UiAlert>{{ t('database_manager.backups.note') }}</UiAlert>
      </template>
    </div>
  </div>
  <DatabaseBackupDialog v-model:open="dialog" :screen="screen" />
</template>
