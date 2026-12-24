<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rendu Natheo-Atelier des fichiers de log : fichiers dans la liste de l'établi, lecture dans le volet
 */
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
  <section class="flex min-h-0 flex-col border-r border-line bg-bench" aria-labelledby="atelier-log-title">
    <h2 id="atelier-log-title" class="m-0 flex items-center gap-2 pt-4 pr-3.5 pb-2.5 pl-[18px] text-[15px] font-[650]">
      {{ t('log.files.title') }}
      <span class="text-[13px] font-medium text-fg-subtle tabular-nums">{{ state.visible.value.length }}</span>
    </h2>
    <div class="px-3.5 pb-3 pl-[18px]"><LogFileFilters :state="state" /></div>
    <LogFileList :state="state" :current="current" bench />
  </section>
  <div class="min-h-0 min-w-0 overflow-auto bg-bg">
    <div v-if="current" class="max-w-[960px] px-10 pt-[26px] pb-[200px] max-[860px]:px-5">
      <LogViewer :key="current" :file-id="current" bench @deleted="deleted" />
    </div>
    <div v-else class="grid h-full place-items-center p-10 text-fg-muted">
      <p class="m-0">{{ t('log.viewer.empty') }}</p>
    </div>
  </div>
</template>
