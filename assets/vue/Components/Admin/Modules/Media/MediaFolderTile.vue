<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Sous-dossier de la planche : dossier à onglet laissant voir ses trois dernières images, nombre de médias et poids,
 * case de sélection et menu ; cible des médias glissés et des fichiers du bureau
 */
import { computed } from 'vue';
import { UiDropdown, UiDropdownItem, UiDropdownSeparator, UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useMediaScreen } from '@/vue/Composables/Admin/Media/mediaScreen';
import { dropTargetId } from '@/vue/Composables/Admin/Media/useMediaDrag';
import { folderKey, pathLabel } from '@/vue/Composables/Admin/Media/mediaFormat';
import { formatSize } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { AdminMediaFolder } from '@/ts/Admin/Api/AdminMedia.type';

const props = defineProps<{ folder: AdminMediaFolder }>();

const { t, bootstrap } = useAdminContext();
const screen = useMediaScreen();
const { explorer, drag, actions } = screen;
const key = computed(() => folderKey(props.folder.id));
const selected = computed(() => explorer.selected.value.has(key.value));
const target = computed(() => ({ folder: props.folder.id }));
const hovered = computed(() => drag.over.value === dropTargetId(target.value));
const elsewhere = computed(() => explorer.place.value.trash || explorer.place.value.search !== '');
const caption = computed(() =>
  elsewhere.value
    ? pathLabel(props.folder.folderPath, t('media.explorer.root'))
    : t('media.explorer.folder_stats', {
        count: props.folder.mediaCount,
        size: formatSize(props.folder.size, bootstrap.locale),
      })
);
const previews = computed(() => props.folder.previewUrls.slice(0, 3));

const onCheck = (event: Event): void => {
  explorer.toggle(key.value, (event.target as HTMLInputElement).checked, (event as MouseEvent).shiftKey);
};
</script>

<template>
  <li
    class="group relative min-w-0 pt-[11px]"
    :data-selected="selected || undefined"
    :data-drop-folder="folder.trashed ? undefined : folder.id"
    :draggable="!folder.trashed"
    @dragstart="drag.start(key, $event)"
    @dragend="drag.end()"
    @dragover="drag.enter(target, $event)"
    @dragleave="drag.leave(target)"
    @drop="drag.drop(target, $event)"
  >
    <button
      type="button"
      class="ui-ring block w-full rounded-[0_10px_10px_10px] text-left disabled:cursor-default"
      :disabled="folder.trashed"
      @click="explorer.openFolder(folder.id)"
    >
      <span
        class="relative grid gap-[9px] rounded-[0_10px_10px_10px] p-[8px_8px_10px] transition-colors before:absolute before:bottom-full before:left-0 before:h-[11px] before:w-[44%] before:rounded-t-lg before:bg-inherit"
        :class="
          selected || hovered
            ? 'bg-[color-mix(in_srgb,var(--primary)_22%,var(--bg))] shadow-[0_0_0_2px_var(--primary)]'
            : 'bg-[color-mix(in_srgb,var(--primary)_12%,var(--bg))] group-hover:bg-[color-mix(in_srgb,var(--primary)_20%,var(--bg))] group-data-drop-active:bg-primary-soft group-data-drop-active:shadow-[0_0_0_2px_var(--primary)]'
        "
      >
        <span
          class="grid aspect-video gap-0.5 overflow-hidden rounded-md bg-bg"
          :class="{
            'grid-cols-[2fr_1fr] grid-rows-2': previews.length === 3,
            'grid-cols-2': previews.length === 2,
            'grid-cols-1': previews.length < 2,
          }"
        >
          <img
            v-for="(url, index) in previews"
            :key="url"
            :src="url"
            alt=""
            loading="lazy"
            class="size-full object-cover"
            :class="index === 0 && previews.length === 3 && 'row-span-2'"
          />
          <span
            v-if="previews.length === 0"
            class="grid place-items-center bg-bg/55 text-[color-mix(in_srgb,var(--primary)_35%,var(--bg))]"
          >
            <UiIcon name="folder" class="size-9" />
          </span>
        </span>
        <span class="grid min-w-0 gap-px px-1">
          <span class="flex items-center gap-[7px] truncate text-sm font-[650] text-on-primary-soft">
            <UiIcon name="folder" class="size-[18px] text-primary" />{{ folder.name }}
          </span>
          <small class="pl-[25px] text-xs text-fg-muted tabular-nums">{{ caption }}</small>
        </span>
      </span>
    </button>
    <label
      class="absolute top-[25px] left-3.5 z-[2] grid size-6 cursor-pointer place-items-center rounded-full bg-bg opacity-0 shadow-[0_1px_3px_rgb(0_0_0/0.25)] group-hover:opacity-100 focus-within:opacity-100 group-data-selected:opacity-100 pointer-coarse:opacity-100 in-data-selecting:opacity-100"
    >
      <input
        type="checkbox"
        class="size-[15px] accent-primary"
        :checked="selected"
        :aria-label="t('media.explorer.select_folder', { name: folder.name })"
        @click="onCheck"
      />
    </label>
    <div
      v-if="!folder.trashed"
      class="absolute top-[23px] right-3 z-[2] opacity-0 group-hover:opacity-100 focus-within:opacity-100 has-aria-expanded:opacity-100 pointer-coarse:opacity-100"
    >
      <UiDropdown
        :label="t('media.folder.menu', { name: folder.name })"
        icon="dots"
        icon-only
        size="sm"
        placement="bottom-end"
      >
        <UiDropdownItem icon="edit" :disabled="!folder.permissions.edit" @select="screen.editFolder(folder)">
          {{ t('media.folder.rename') }}
        </UiDropdownItem>
        <UiDropdownItem icon="folder-move" :disabled="!folder.permissions.edit" @select="screen.moveTo([key])">
          {{ t('media.folder.move') }}
        </UiDropdownItem>
        <UiDropdownItem icon="download" @select="actions.download([key])">
          {{ t('media.folder.download') }}
        </UiDropdownItem>
        <UiDropdownSeparator />
        <UiDropdownItem icon="trash" danger :disabled="!folder.permissions.edit" @select="actions.trash([key])">
          {{ t('media.folder.trash') }}
        </UiDropdownItem>
      </UiDropdown>
    </div>
  </li>
</template>
