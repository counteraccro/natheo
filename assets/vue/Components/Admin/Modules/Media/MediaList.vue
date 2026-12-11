<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Vue en liste de la médiathèque : dossiers puis médias, avec type, dimensions, poids, date et auteur
 */
import { computed } from 'vue';
import { UiIcon } from '@ui';
import MediaThumb from '@admin/Modules/Media/MediaThumb.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useMediaScreen } from '@/vue/Composables/Admin/Media/mediaScreen';
import { formatDateTime } from '@/vue/Composables/Admin/Screen/screenFormat';
import {
  folderKey,
  formatDuration,
  formatSize,
  mediaKey,
  pathLabel,
  type MediaKey,
} from '@/vue/Composables/Admin/Media/mediaFormat';
import type { AdminMedia } from '@/ts/Admin/Api/AdminMedia.type';

const { t, bootstrap } = useAdminContext();
const { explorer, drag } = useMediaScreen();
const { folders, medias, selected, place } = explorer;
const locale = bootstrap.locale;
const showWhere = computed(() => place.value.trash || place.value.search !== '');
const allChecked = computed(
  () => explorer.visibleKeys.value.length > 0 && explorer.visibleKeys.value.every((key) => selected.value.has(key))
);

const check = (key: MediaKey, event: Event): void => {
  explorer.toggle(key, (event.target as HTMLInputElement).checked, (event as MouseEvent).shiftKey);
};
const checkAll = (event: Event): void => {
  const keys = explorer.visibleKeys.value;
  const checked = (event.target as HTMLInputElement).checked;
  explorer.setSelection(
    checked ? [...new Set([...selected.value, ...keys])] : [...selected.value].filter((key) => !keys.includes(key))
  );
};
const dimensions = (media: AdminMedia): string => {
  if (media.type === 'file') return '—';
  const size = media.width && media.height ? `${media.width} × ${media.height}` : '…';
  return media.type === 'video' && media.duration !== null ? `${size}, ${formatDuration(media.duration)}` : size;
};

const CELL = 'border-b border-line px-3 py-2 align-middle';
const HEAD = 'border-b border-line px-3 py-2 text-left text-xs font-[650] text-fg-muted whitespace-nowrap';
</script>

<template>
  <div class="-mt-1.5 overflow-x-auto">
    <table class="w-full border-collapse text-sm">
      <thead>
        <tr>
          <th :class="HEAD" class="w-8">
            <input
              type="checkbox"
              class="size-[15px] accent-primary"
              :checked="allChecked"
              :aria-label="t('media.explorer.select_all')"
              @change="checkAll"
            />
          </th>
          <th :class="HEAD">
            <span class="sr-only">{{ t('media.list.preview') }}</span>
          </th>
          <th :class="HEAD">{{ t('media.list.name') }}</th>
          <th v-if="showWhere" :class="HEAD">{{ t('media.list.folder') }}</th>
          <th :class="HEAD">{{ t('media.list.type') }}</th>
          <th :class="HEAD">{{ t('media.list.dimensions') }}</th>
          <th :class="HEAD">{{ t('media.list.size') }}</th>
          <th :class="HEAD">{{ place.trash ? t('media.list.trashed_at') : t('media.list.created_at') }}</th>
          <th :class="HEAD">{{ t('media.list.author') }}</th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="folder in folders"
          :key="`f${folder.id}`"
          :class="[selected.has(folderKey(folder.id)) && 'bg-primary-soft/50', 'data-drop-active:bg-primary-soft']"
          :data-drop-folder="folder.trashed ? undefined : folder.id"
          :draggable="!folder.trashed"
          @dragstart="drag.start(folderKey(folder.id), $event)"
          @dragend="drag.end()"
          @dragover="drag.enter({ folder: folder.id }, $event)"
          @drop="drag.drop({ folder: folder.id }, $event)"
        >
          <td :class="CELL">
            <input
              type="checkbox"
              class="size-[15px] accent-primary"
              :checked="selected.has(folderKey(folder.id))"
              :aria-label="t('media.explorer.select_folder', { name: folder.name })"
              @click="check(folderKey(folder.id), $event)"
            />
          </td>
          <td :class="CELL" class="w-14 pr-0">
            <span class="grid h-8 w-11 place-items-center text-primary"><UiIcon name="folder" class="size-5" /></span>
          </td>
          <td :class="CELL">
            <button
              type="button"
              class="ui-ring rounded-sm text-left font-semibold hover:text-primary hover:underline disabled:hover:no-underline"
              :disabled="folder.trashed"
              @click="explorer.openFolder(folder.id)"
            >
              {{ folder.name }}
            </button>
          </td>
          <td v-if="showWhere" :class="CELL" class="text-[12.5px] text-fg-subtle">
            {{ pathLabel(folder.folderPath, t('media.explorer.root')) }}
          </td>
          <td :class="CELL">{{ t('media.list.folder_type') }}</td>
          <td :class="CELL" class="text-fg-subtle">
            {{ t('media.explorer.media_count', { count: folder.mediaCount }) }}
          </td>
          <td :class="CELL" class="tabular-nums">{{ formatSize(folder.size, locale) }}</td>
          <td :class="CELL" class="whitespace-nowrap">
            {{ formatDateTime(folder.trashedAt ?? folder.createdAt, locale) }}
          </td>
          <td :class="CELL">{{ folder.author?.login ?? t('media.explorer.author_deleted') }}</td>
        </tr>
        <tr
          v-for="media in medias"
          :key="`m${media.id}`"
          :class="[
            selected.has(mediaKey(media.id)) && 'bg-primary-soft/50',
            place.media === media.id && 'bg-primary-soft',
          ]"
          :draggable="!media.trashed"
          @dragstart="drag.start(mediaKey(media.id), $event)"
          @dragend="drag.end()"
        >
          <td :class="CELL">
            <input
              type="checkbox"
              class="size-[15px] accent-primary"
              :checked="selected.has(mediaKey(media.id))"
              :aria-label="t('media.explorer.select', { name: media.title })"
              @click="check(mediaKey(media.id), $event)"
            />
          </td>
          <td :class="CELL" class="w-14 pr-0">
            <span class="grid h-8 w-11 place-items-center overflow-hidden rounded-[5px] bg-surface text-fg-subtle">
              <MediaThumb :media="media" size="mini" />
            </span>
          </td>
          <td :class="CELL">
            <button
              type="button"
              class="ui-ring rounded-sm text-left font-semibold hover:text-primary hover:underline"
              @click="explorer.openMedia(media.id)"
            >
              {{ media.title }}
            </button>
            <div class="text-xs text-fg-subtle">{{ media.name }}</div>
          </td>
          <td v-if="showWhere" :class="CELL" class="text-[12.5px] text-fg-subtle">
            {{ pathLabel(media.folderPath, t('media.explorer.root')) }}
          </td>
          <td :class="CELL">{{ media.extension.toUpperCase() }}</td>
          <td :class="CELL" class="whitespace-nowrap tabular-nums">{{ dimensions(media) }}</td>
          <td :class="CELL" class="tabular-nums">{{ formatSize(media.size, locale) }}</td>
          <td :class="CELL" class="whitespace-nowrap">
            {{ formatDateTime(media.trashedAt ?? media.createdAt, locale) }}
          </td>
          <td :class="CELL">{{ media.author?.login ?? t('media.explorer.author_deleted') }}</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
