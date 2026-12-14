<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture d'un fichier de log : informations, téléchargement, suppression, recherche, filtre de niveau et lignes
 * paginées, les plus récentes d'abord
 */
import { computed } from 'vue';
import { UiButton, UiEmptyState, UiIcon, UiInput, UiSegmentedControl, UiSkeleton } from '@ui';
import LogEntryRow from '@admin/Modules/Log/LogEntryRow.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useLogViewer } from '@/vue/Composables/Admin/Log/useLogViewer';
import { LOG_CHANNELS, LOG_LEVEL_GROUPS } from '@/vue/Composables/Admin/Log/logFormat';
import { formatSize } from '@/vue/Composables/Admin/Media/mediaFormat';
import { formatDateTime } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { AdminLogLevelGroup } from '@/ts/Admin/Api/AdminLog.type';

/** bench : rendu dans le volet de l'établi Natheo-Atelier */
const props = defineProps<{ fileId: string; bench?: boolean }>();
const emit = defineEmits<{ deleted: [id: string] }>();

const { t, bootstrap } = useAdminContext();
const viewer = useLogViewer(props.fileId);
const { file, missing, entries, level, term, downloading } = viewer;
const { items, total, page, lastPage, loading } = entries;

const levels = computed(() => {
  const counts = file.value?.levelCounts;
  return [
    {
      value: '' as AdminLogLevelGroup | '',
      label: t('log.viewer.level_option', { name: t('log.viewer.level_all'), count: file.value?.lineCount ?? 0 }),
    },
    ...LOG_LEVEL_GROUPS.map((group) => ({
      value: group.value as AdminLogLevelGroup | '',
      label: t('log.viewer.level_option', { name: t(group.label), count: counts?.[group.value] ?? 0 }),
      disabled: (counts?.[group.value] ?? 0) === 0 && level.value !== group.value,
    })),
  ];
});
const searched = computed(() => entries.search.value.trim());
const first = computed(() => (page.value - 1) * entries.itemsPerPage.value + 1);

const remove = async (): Promise<void> => {
  if (await viewer.remove()) emit('deleted', props.fileId);
};
</script>

<template>
  <div v-if="missing" class="grid place-items-center px-5 py-16 text-center text-fg-subtle">
    <UiEmptyState :title="t('log.viewer.missing')" />
  </div>
  <div v-else-if="file === null" class="p-5"><UiSkeleton :lines="8" /></div>
  <template v-else>
    <header class="flex items-start gap-3.5 border-b border-line" :class="bench ? 'pb-4' : 'px-5 py-4'">
      <div class="min-w-0 flex-1">
        <h2 class="m-0 font-mono font-[650] [overflow-wrap:anywhere]" :class="bench ? 'text-xl' : 'text-[15px]'">
          {{ file.path }}
        </h2>
        <ul class="m-0 mt-1.5 flex list-none flex-wrap gap-x-3.5 gap-y-1 p-0 text-[12.5px] text-fg-subtle">
          <li>{{ t(LOG_CHANNELS[file.channel]) }}</li>
          <li v-if="file.environment">{{ t('log.viewer.fact_environment', { environment: file.environment }) }}</li>
          <li>{{ formatSize(file.size, bootstrap.locale) }}</li>
          <li>{{ t('log.viewer.fact_lines', { count: file.lineCount ?? 0 }) }}</li>
          <li>{{ t('log.viewer.fact_updated', { date: formatDateTime(file.updatedAt, bootstrap.locale) }) }}</li>
        </ul>
      </div>
      <div class="flex shrink-0 gap-2">
        <UiButton size="sm" icon="download" :loading="downloading" @click="viewer.download()">
          {{ t('log.viewer.download') }}
        </UiButton>
        <UiButton size="sm" variant="danger-soft" icon="trash" @click="remove()">{{ t('log.viewer.delete') }}</UiButton>
      </div>
    </header>

    <div class="flex flex-wrap items-center gap-2.5 border-b border-line" :class="bench ? 'py-3' : 'px-5 py-3'">
      <label class="relative block min-w-[220px] flex-1">
        <UiIcon
          name="search"
          class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-fg-subtle"
        />
        <span class="sr-only">{{ t('log.viewer.search_label') }}</span>
        <UiInput v-model="term" type="search" class="pl-8" :placeholder="t('log.viewer.search_label')" />
      </label>
      <UiSegmentedControl v-model="level" :options="levels" :label="t('log.viewer.level_label')" />
    </div>

    <div v-if="loading && items.length === 0" class="p-5"><UiSkeleton :lines="8" /></div>
    <p v-else-if="items.length === 0" class="m-0 px-5 py-10 text-center text-fg-muted">
      {{ searched !== '' ? t('log.viewer.empty_search') : t('log.viewer.empty_level') }}
    </p>
    <ul
      v-else
      class="m-0 list-none p-0"
      :class="{ '-ml-3 [&>li]:pr-0 [&>li]:pl-3': bench }"
      :aria-label="t('log.viewer.entries_label')"
      :aria-busy="loading"
    >
      <LogEntryRow
        v-for="entry in items"
        :key="entry.line"
        :entry="entry"
        :term="searched"
        :dated="file.date !== null"
        :show-channel="file.channel === 'app'"
      />
    </ul>

    <nav
      v-if="lastPage > 1"
      class="flex flex-wrap items-center justify-between gap-2 border-t border-line text-[13px] text-fg-muted"
      :class="bench ? 'py-2.5' : 'px-5 py-2.5'"
      :aria-label="t('log.viewer.pages_label')"
    >
      <span class="tabular-nums">{{
        t('log.viewer.range', { from: first, to: first + items.length - 1, count: total })
      }}</span>
      <span class="flex gap-2">
        <UiButton size="sm" icon="chevron-left" :disabled="page <= 1" @click="page--">{{
          t('log.viewer.newer')
        }}</UiButton>
        <UiButton size="sm" :disabled="page >= lastPage" @click="page++">
          {{ t('log.viewer.older') }}
          <UiIcon name="chevron-right" class="size-4" />
        </UiButton>
      </span>
    </nav>
  </template>
</template>
