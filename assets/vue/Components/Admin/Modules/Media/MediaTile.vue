<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Média de la planche : vignette à ses proportions, titre, case de sélection, repères d'usage et de texte
 * alternatif manquant ; se glisse sur un dossier ou la corbeille
 */
import { computed } from 'vue';
import { UiIcon } from '@ui';
import MediaThumb from '@admin/Modules/Media/MediaThumb.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useMediaScreen } from '@/vue/Composables/Admin/Media/mediaScreen';
import { formatDuration, mediaKey, mediaRatio, missesAlt, pathLabel } from '@/vue/Composables/Admin/Media/mediaFormat';
import { formatSize } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { AdminMedia } from '@/ts/Admin/Api/AdminMedia.type';

const props = defineProps<{ media: AdminMedia }>();

const { t, bootstrap } = useAdminContext();
const { explorer, drag } = useMediaScreen();
const key = computed(() => mediaKey(props.media.id));
const selected = computed(() => explorer.selected.value.has(key.value));
const current = computed(() => explorer.place.value.media === props.media.id);
const elsewhere = computed(() => explorer.place.value.trash || explorer.place.value.search !== '');
const ratio = computed(() => mediaRatio(props.media));
const caption = computed(() => {
  if (elsewhere.value) return pathLabel(props.media.folderPath, t('media.explorer.root'));
  return props.media.type === 'file'
    ? `${props.media.extension.toUpperCase()}, ${formatSize(props.media.size, bootstrap.locale)}`
    : '';
});

const onCheck = (event: Event): void => {
  explorer.toggle(key.value, (event.target as HTMLInputElement).checked, (event as MouseEvent).shiftKey);
};
</script>

<template>
  <li
    class="group relative min-w-0"
    :style="{ flex: `${ratio} 1 calc(${ratio} * 150px)`, maxWidth: `calc(${ratio} * 300px)` }"
    :data-selected="selected || undefined"
    :draggable="!media.trashed"
    @dragstart="drag.start(key, $event)"
    @dragend="drag.end()"
  >
    <button
      type="button"
      class="ui-ring grid w-full cursor-pointer gap-2 rounded-md text-left"
      :aria-current="current || undefined"
      @click="explorer.openMedia(media.id)"
    >
      <span
        class="relative grid place-items-center overflow-hidden rounded-md bg-surface shadow-[inset_0_0_0_1px_rgb(17_17_20/0.06)] transition-colors"
        :class="[
          selected && 'bg-primary-soft! shadow-[inset_0_0_0_2px_var(--primary)]!',
          current && 'shadow-[0_0_0_2px_var(--bg),0_0_0_4px_var(--primary)]',
        ]"
        :style="{ aspectRatio: ratio }"
      >
        <MediaThumb :media="media" />
      </span>
      <span class="grid min-w-0 gap-px px-0.5">
        <span class="truncate text-[13px] font-[550]" :class="current && 'text-primary'">{{ media.title }}</span>
        <span v-if="media.duration !== null" class="sr-only">{{
          t('media.explorer.duration', { duration: formatDuration(media.duration) })
        }}</span>
        <small v-if="caption" class="truncate text-xs text-fg-subtle">{{ caption }}</small>
      </span>
    </button>
    <label
      class="absolute top-2 left-2 z-[2] grid size-6 cursor-pointer place-items-center rounded-full bg-bg opacity-0 shadow-[0_1px_3px_rgb(0_0_0/0.25)] transition-opacity group-hover:opacity-100 focus-within:opacity-100 group-data-selected:opacity-100 pointer-coarse:opacity-100 in-data-selecting:opacity-100"
    >
      <input
        type="checkbox"
        class="size-[15px] accent-primary"
        :checked="selected"
        :aria-label="t('media.explorer.select', { name: media.title })"
        @click="onCheck"
      />
    </label>
    <span
      v-if="!media.trashed && (missesAlt(media) || media.usageCount > 0)"
      class="absolute top-2 right-2 z-[2] flex gap-1"
    >
      <span
        v-if="missesAlt(media)"
        class="grid size-[22px] place-items-center rounded-full bg-warning-soft text-warning shadow-[0_1px_3px_rgb(0_0_0/0.2)]"
        :title="t('media.explorer.missing_alt')"
      >
        <UiIcon name="exclamation-circle" class="size-3.5" :label="t('media.explorer.missing_alt')" />
      </span>
      <span
        v-if="media.usageCount > 0"
        class="inline-flex h-[22px] items-center gap-[3px] rounded-full bg-image-badge/70 px-[7px] text-[11.5px] font-[650] text-on-image-badge"
        :title="t('media.explorer.used_by', { count: media.usageCount })"
      >
        <UiIcon name="link" class="size-[13px]" />{{ media.usageCount }}
        <span class="sr-only">{{ t('media.explorer.used_by', { count: media.usageCount }) }}</span>
      </span>
    </span>
  </li>
</template>
