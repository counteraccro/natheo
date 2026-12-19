<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * En-tête de la médiathèque (chemin du dossier ou titre des résultats, de la corbeille, actions) et outils : recherche,
 * type, images sans texte alternatif, tri et affichage
 */
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { UiButton, UiIcon, UiSelect } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useMediaScreen } from '@/vue/Composables/Admin/Media/mediaScreen';
import { CONTROL_CLASSES } from '@/vue/Composables/Admin/Ui/controlClasses';
import { MEDIA_SORTS, type MediaSort, type MediaView } from '@/vue/Composables/Admin/Media/useMediaExplorer';
import { formatSize } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { AdminMediaType } from '@/ts/Admin/Api/AdminMedia.type';

const { t, bootstrap } = useAdminContext();
const screen = useMediaScreen();
const { explorer, actions } = screen;
const { place, counts, total, folders, currentFolder } = explorer;

const term = ref(place.value.search);
let timer = 0;
watch(
  () => place.value.search,
  (search) => {
    if (search !== term.value.trim()) term.value = search;
  }
);
const onSearch = (): void => {
  window.clearTimeout(timer);
  timer = window.setTimeout(() => void explorer.go({ search: term.value.trim(), trash: false, media: null }), 300);
};
onBeforeUnmount(() => window.clearTimeout(timer));

const crumbs = computed(() => [
  ...(currentFolder.value?.folderPath ?? []),
  ...(currentFolder.value ? [{ id: currentFolder.value.id, name: currentFolder.value.name }] : []),
]);

const subtitle = computed(() => {
  if (place.value.trash) return t('media.explorer.trash_text', { count: counts.value.trash });
  if (place.value.search) {
    return t('media.explorer.results_text', { medias: total.value, folders: folders.value.length });
  }
  const folder = currentFolder.value;
  if (folder === null) {
    const size = formatSize(counts.value.size, bootstrap.locale);
    return t('media.explorer.root_text', { here: total.value, count: counts.value.library, size });
  }
  const size = formatSize(folder.size, bootstrap.locale);
  return total.value === folder.mediaCount
    ? t('media.explorer.folder_text', { count: total.value, size })
    : t('media.explorer.folder_deep_text', { here: total.value, count: folder.mediaCount, size });
});

const TYPES: { value: AdminMediaType | ''; label: string }[] = [
  { value: '', label: t('media.explorer.type_all') },
  { value: 'img', label: t('media.explorer.type_img') },
  { value: 'video', label: t('media.explorer.type_video') },
  { value: 'file', label: t('media.explorer.type_file') },
];
const SORT_LABELS: Record<MediaSort, string> = {
  recent: t('media.explorer.sort_recent'),
  old: t('media.explorer.sort_old'),
  az: t('media.explorer.sort_az'),
  za: t('media.explorer.sort_za'),
  size: t('media.explorer.sort_size'),
};
const sortOptions = MEDIA_SORTS.map((value) => ({ value, label: SORT_LABELS[value] }));
const sort = computed({
  get: () => place.value.sort,
  set: (value) => void explorer.go({ sort: value as MediaSort }),
});
const VIEWS: { value: MediaView; icon: 'grid' | 'list'; label: string }[] = [
  { value: 'grid', icon: 'grid', label: t('media.explorer.view_grid') },
  { value: 'list', icon: 'list', label: t('media.explorer.view_list') },
];

const SEGMENT = 'flex rounded-[9px] bg-surface p-0.5';
const SEGMENT_BUTTON =
  'ui-ring h-7 rounded-[7px] text-[13px] font-semibold text-fg-muted hover:text-fg aria-pressed:bg-bg aria-pressed:text-fg aria-pressed:shadow-[0_1px_2px_rgb(0_0_0/0.08),0_0_0_1px_var(--line)]';
</script>

<template>
  <header class="flex flex-wrap items-end gap-x-5 gap-y-3 px-6 pt-5 pb-3.5">
    <div class="min-w-0 flex-[1_1_320px]">
      <h2 v-if="place.trash" class="m-0 text-[22px] leading-tight font-[650] tracking-[-0.015em]">
        {{ t('media.explorer.trash_title') }}
      </h2>
      <h2 v-else-if="place.search" class="m-0 text-[22px] leading-tight font-[650] tracking-[-0.015em]">
        {{ t('media.explorer.results_title', { search: place.search }) }}
      </h2>
      <h2
        v-else
        class="m-0 flex flex-wrap items-baseline gap-x-1 gap-y-0.5 text-[22px] leading-tight font-[650] tracking-[-0.015em]"
      >
        <span class="sr-only">{{ t('media.explorer.folder_prefix') }}</span>
        <template v-if="crumbs.length">
          <button
            type="button"
            class="ui-ring -mx-1 rounded-md px-1 font-medium text-fg-subtle hover:bg-primary-soft hover:text-primary"
            @click="explorer.openFolder(null)"
          >
            {{ t('media.explorer.root') }}
          </button>
          <template v-for="(crumb, index) in crumbs" :key="crumb.id">
            <span class="px-0.5 font-normal text-line-strong" aria-hidden="true">/</span>
            <span v-if="index === crumbs.length - 1" aria-current="page">{{ crumb.name }}</span>
            <button
              v-else
              type="button"
              class="ui-ring -mx-1 rounded-md px-1 font-medium text-fg-subtle hover:bg-primary-soft hover:text-primary"
              @click="explorer.openFolder(crumb.id)"
            >
              {{ crumb.name }}
            </button>
          </template>
        </template>
        <span v-else aria-current="page">{{ t('media.explorer.root') }}</span>
      </h2>
      <p class="mt-1 mb-0 text-[13px] text-fg-subtle">{{ subtitle }}</p>
    </div>
    <div class="flex flex-wrap gap-2 @max-[680px]:w-full">
      <template v-if="place.trash">
        <UiButton size="sm" icon="chevron-left" @click="explorer.openFolder(place.folder)">
          {{ t('media.explorer.back') }}
        </UiButton>
        <UiButton
          size="sm"
          variant="danger-soft"
          icon="trash"
          :disabled="counts.trash === 0"
          @click="actions.emptyTrash()"
        >
          {{ t('media.explorer.empty_trash') }}
        </UiButton>
      </template>
      <template v-else-if="screen.canCreate">
        <UiButton size="sm" icon="folder-plus" @click="screen.editFolder(null)">{{
          t('media.explorer.new_folder')
        }}</UiButton>
        <UiButton size="sm" variant="primary" icon="upload" @click="screen.chooseFiles()">
          {{ t('media.explorer.add_files') }}
        </UiButton>
      </template>
    </div>
  </header>

  <div
    class="sticky top-0 z-[4] flex flex-wrap items-center gap-2 border-y border-line bg-bg/90 px-6 py-2.5 backdrop-blur-md"
  >
    <template v-if="!place.trash">
      <div class="relative max-w-[340px] flex-[1_1_220px] @max-[680px]:max-w-none @max-[680px]:basis-full">
        <UiIcon
          name="search"
          class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-fg-subtle"
        />
        <input
          v-model="term"
          type="search"
          autocomplete="off"
          :placeholder="t('media.explorer.search_placeholder')"
          :aria-label="t('media.explorer.search_label')"
          :class="[CONTROL_CLASSES, 'h-8 pr-3 pl-9 text-sm']"
          @input="onSearch"
          @keydown.esc="((term = ''), onSearch())"
        />
      </div>
      <div :class="SEGMENT" role="group" :aria-label="t('media.explorer.type_label')">
        <button
          v-for="type in TYPES"
          :key="type.value"
          type="button"
          :class="[SEGMENT_BUTTON, 'px-[11px]']"
          :aria-pressed="place.type === type.value"
          @click="explorer.go({ type: type.value })"
        >
          {{ type.label }}
        </button>
      </div>
      <button
        v-if="counts.missingAlt > 0 || place.missingAlt"
        type="button"
        class="ui-ring inline-flex h-8 items-center gap-1.5 rounded-lg border border-line-strong bg-bg px-2.5 text-[13px] font-semibold text-fg-muted aria-pressed:border-warning aria-pressed:bg-warning-soft aria-pressed:text-warning"
        :aria-pressed="place.missingAlt"
        @click="explorer.go({ missingAlt: !place.missingAlt })"
      >
        <UiIcon name="exclamation-circle" class="size-4 text-warning" />{{ t('media.explorer.missing_alt_filter') }}
        <span
          class="h-[18px] min-w-[18px] rounded-full bg-warning-soft px-[5px] text-center text-[11.5px] leading-[18px] text-warning"
        >
          {{ counts.missingAlt }}
        </span>
      </button>
    </template>
    <span class="flex-1" />
    <div v-if="!place.trash" class="w-44">
      <UiSelect v-model="sort" size="sm" :options="sortOptions" :aria-label="t('media.explorer.sort_label')" />
    </div>
    <div :class="SEGMENT" role="group" :aria-label="t('media.explorer.view_label')">
      <button
        v-for="view in VIEWS"
        :key="view.value"
        type="button"
        :class="[SEGMENT_BUTTON, 'grid w-8 place-items-center']"
        :aria-pressed="place.view === view.value"
        :aria-label="view.label"
        @click="explorer.go({ view: view.value })"
      >
        <UiIcon :name="view.icon" class="size-4" />
      </button>
    </div>
  </div>
</template>
