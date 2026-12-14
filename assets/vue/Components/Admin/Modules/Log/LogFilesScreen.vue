<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fichiers de log : liste filtrée à gauche, lecture du fichier ouvert à droite
 */
import { AdminPageHeader } from '@ui';
import LogFileFilters from '@admin/Modules/Log/LogFileFilters.vue';
import LogFileList from '@admin/Modules/Log/LogFileList.vue';
import LogViewer from '@admin/Modules/Log/LogViewer.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useLogFilesScreen } from '@/vue/Composables/Admin/Log/useLogFilesScreen';
import { usePageTitle } from '@/vue/Composables/Admin/usePageTitle';

const { t } = useAdminContext();
const { state, current, deleted } = useLogFilesScreen();

usePageTitle(() => ({ title: t('log.files.title'), icon: 'journal' }));
</script>

<template>
  <AdminPageHeader :title="t('log.files.title')" :description="t('log.files.description')" icon="journal" />
  <div class="grid grid-cols-[340px_minmax(0,1fr)] items-start gap-5 max-[1100px]:grid-cols-1">
    <section
      class="sticky top-20 flex max-h-[calc(100vh-7rem)] flex-col overflow-hidden rounded-lg border border-line bg-bg shadow-panel max-[1100px]:static max-[1100px]:max-h-[360px]"
      aria-labelledby="log-files-title"
    >
      <h2
        id="log-files-title"
        class="m-0 flex items-center gap-2 border-b border-line px-4 py-3 text-[15px] font-[650]"
      >
        {{ t('log.files.list') }}
        <span class="text-[13px] font-medium text-fg-subtle tabular-nums">{{ state.visible.value.length }}</span>
      </h2>
      <div class="border-b border-line p-3.5"><LogFileFilters :state="state" /></div>
      <LogFileList :state="state" :current="current" />
    </section>
    <section class="min-w-0 rounded-lg border border-line bg-bg shadow-panel" :aria-label="t('log.viewer.label')">
      <LogViewer v-if="current" :key="current" :file-id="current" @deleted="deleted" />
      <p v-else class="m-0 px-5 py-16 text-center text-fg-muted">{{ t('log.viewer.empty') }}</p>
    </section>
  </div>
</template>
