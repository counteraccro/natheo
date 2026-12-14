<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Colonne des dossiers de la médiathèque : arbre avec le nombre de médias de chaque dossier, corbeille en pied ;
 * chaque entrée reçoit les médias glissés et les fichiers du bureau
 */
import { computed } from 'vue';
import { UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useMediaScreen } from '@/vue/Composables/Admin/Media/mediaScreen';
import { formatSize } from '@/vue/Composables/Admin/Screen/screenFormat';
import { dropTargetId, type MediaDropTarget } from '@/vue/Composables/Admin/Media/useMediaDrag';
import type { AdminMediaFolder } from '@/ts/Admin/Api/AdminMedia.type';

const { t, bootstrap } = useAdminContext();
const { explorer, drag } = useMediaScreen();
const { place, counts } = explorer;
const libraryText = computed(() =>
  t('media.rail.library', { count: counts.value.library, size: formatSize(counts.value.size, bootstrap.locale) })
);

interface RailRow {
  folder: AdminMediaFolder;
  depth: number;
}

const rows = computed<RailRow[]>(() => {
  const walk = (parent: number | null, depth: number): RailRow[] =>
    explorer.childrenOf(parent).flatMap((folder) => [{ folder, depth }, ...walk(folder.id, depth + 1)]);
  return walk(null, 1);
});
const browsing = computed(() => !place.value.trash && place.value.search === '');
const isCurrent = (id: number | null): boolean => browsing.value && place.value.folder === id;
const hovered = (target: MediaDropTarget): boolean => drag.over.value === dropTargetId(target);

const ENTRY =
  'ui-ring flex h-[34px] w-full items-center gap-[9px] rounded-lg px-2.5 text-left font-[550] text-fg-muted hover:bg-bench-hover hover:text-fg aria-[current=true]:bg-bg aria-[current=true]:font-[650] aria-[current=true]:text-fg aria-[current=true]:shadow-[0_0_0_1px_var(--line),0_1px_2px_rgb(17_17_20/0.05)] data-drop-active:bg-primary-soft data-drop-active:text-on-primary-soft data-drop-active:shadow-[0_0_0_2px_var(--primary)]';
const OVER = 'bg-primary-soft! text-on-primary-soft! shadow-[0_0_0_2px_var(--primary)]!';
</script>

<template>
  <nav
    class="flex min-h-0 flex-col border-r border-line bg-bench px-2.5 pt-3.5 pb-3"
    :aria-label="t('media.rail.label')"
  >
    <ul class="m-0 grid flex-1 list-none content-start gap-px overflow-auto p-0">
      <li>
        <button
          type="button"
          :class="[ENTRY, hovered({ folder: null }) && OVER]"
          :aria-current="isCurrent(null) || undefined"
          data-drop-folder=""
          @click="explorer.openFolder(null)"
          @dragover="drag.enter({ folder: null }, $event)"
          @dragleave="drag.leave({ folder: null })"
          @drop="drag.drop({ folder: null }, $event)"
        >
          <UiIcon name="image" class="size-4 text-fg-subtle" />
          <span class="min-w-0 flex-1 truncate">{{ t('media.rail.all') }}</span>
          <span class="text-xs font-medium text-fg-subtle tabular-nums">{{ counts.library }}</span>
        </button>
      </li>
      <li v-for="row in rows" :key="row.folder.id">
        <button
          type="button"
          :class="[ENTRY, hovered({ folder: row.folder.id }) && OVER]"
          :style="{ paddingLeft: `${10 + row.depth * 14}px` }"
          :aria-current="isCurrent(row.folder.id) || undefined"
          :data-drop-folder="row.folder.id"
          @click="explorer.openFolder(row.folder.id)"
          @dragover="drag.enter({ folder: row.folder.id }, $event)"
          @dragleave="drag.leave({ folder: row.folder.id })"
          @drop="drag.drop({ folder: row.folder.id }, $event)"
        >
          <UiIcon name="folder" class="size-4 text-fg-subtle" />
          <span class="min-w-0 flex-1 truncate">{{ row.folder.name }}</span>
          <span class="text-xs font-medium text-fg-subtle tabular-nums">{{ row.folder.mediaCount }}</span>
        </button>
      </li>
    </ul>
    <div class="mt-2.5 grid gap-2 border-t border-line pt-2.5">
      <button
        type="button"
        :class="[ENTRY, hovered('trash') && 'bg-danger-soft! text-danger! shadow-[0_0_0_2px_var(--danger)]!']"
        :aria-current="place.trash || undefined"
        @click="explorer.go({ trash: true, search: '', media: null }, true)"
        @dragover="drag.enter('trash', $event)"
        @dragleave="drag.leave('trash')"
        @drop="drag.drop('trash', $event)"
      >
        <UiIcon name="trash" class="size-4 text-fg-subtle" />
        <span class="min-w-0 flex-1 truncate">{{ t('media.rail.trash') }}</span>
        <span class="text-xs font-medium text-fg-subtle tabular-nums">{{ counts.trash }}</span>
      </button>
      <p class="m-0 px-2.5 text-xs text-fg-subtle">{{ libraryText }}</p>
    </div>
  </nav>
</template>
