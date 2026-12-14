<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Sélecteur de médias : dossiers, recherche dans toute la médiathèque, envoi dans le dossier ouvert, choix d'une image,
 * d'un document ou d'une vidéo ; émet le média choisi dans la langue du texte
 */
import { computed, onBeforeUnmount, ref, useTemplateRef, watch } from 'vue';
import { UiButton, UiDialog, UiEmptyState, UiFileDrop, UiIcon, UiProgress, UiSkeleton } from '@ui';
import MediaThumb from '@admin/Modules/Media/MediaThumb.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { CONTROL_CLASSES } from '@/vue/Composables/Admin/Ui/controlClasses';
import { formatDuration, mediaRatio, pathLabel } from '@/vue/Composables/Admin/Media/mediaFormat';
import { formatSize } from '@/vue/Composables/Admin/Screen/screenFormat';
import { FOLDER_COLLECTION } from '@/vue/Composables/Admin/Media/useMediaExplorer';
import {
  createMediaPicker,
  pickerChoice,
  type MediaPickerChoice,
  type MediaPickerType,
} from '@/vue/Composables/Admin/Media/useMediaPicker';

const props = defineProps<{ type: MediaPickerType; locale: string }>();
const open = defineModel<boolean>('open', { default: false });
const emit = defineEmits<{ choose: [choice: MediaPickerChoice] }>();

const { t, api, bootstrap, can, translator } = useAdminContext();
translator.loadDomain('media').catch(() => undefined);
const canUpload = can.canOperation('admin_media_post');
const picker = createMediaPicker({
  api,
  type: props.type,
  locale: props.locale,
  upload: canUpload
    ? {
        t,
        limits: bootstrap.options.media,
        locale: props.locale,
        folderIri: (id) => (id === null ? null : `${bootstrap.api.prefix}${FOLDER_COLLECTION}/${id}`),
      }
    : undefined,
});
const { path, folders, medias, total, hasMore, loading, chosen, upload } = picker;
const fileDrop = useTemplateRef<InstanceType<typeof UiFileDrop>>('fileDrop');
const term = ref('');
const loadingMore = ref(false);
let timer = 0;

// Recalculé une fois le domaine media chargé
const labels = computed(
  () =>
    ({
      img: {
        title: t('media.picker.title_img'),
        search: t('media.picker.search_img'),
        upload: t('media.picker.upload_img'),
        empty: t('media.picker.empty_img'),
        emptySearch: t('media.picker.empty_search_img'),
        hint: t('media.picker.hint_img'),
      },
      file: {
        title: t('media.picker.title_file'),
        search: t('media.picker.search_file'),
        upload: t('media.picker.upload_file'),
        empty: t('media.picker.empty_file'),
        emptySearch: t('media.picker.empty_search_file'),
        hint: t('media.picker.hint_file'),
      },
      video: {
        title: t('media.picker.title_video'),
        search: t('media.picker.search_video'),
        upload: t('media.picker.upload_video'),
        empty: t('media.picker.empty_video'),
        emptySearch: t('media.picker.empty_search_video'),
        hint: t('media.picker.hint_video'),
      },
    })[props.type]
);
const accept = { img: 'image/*', video: 'video/*', file: undefined }[props.type];
const searching = computed(() => picker.search.value.trim() !== '');
const empty = computed(() => !loading.value && folders.value.length === 0 && medias.value.length === 0);
const uploads = computed(() => upload?.items.filter((item) => item.status !== 'done') ?? []);

const onSearch = (): void => {
  window.clearTimeout(timer);
  timer = window.setTimeout(() => (picker.search.value = term.value.trim()), 300);
};
const openFolder = (folder: { id: number; name: string } | null): void => {
  term.value = '';
  picker.openFolder(folder);
};
const more = async (): Promise<void> => {
  loadingMore.value = true;
  try {
    await picker.loadMore();
  } finally {
    loadingMore.value = false;
  }
};
const submit = (): void => {
  if (!chosen.value) return;
  emit('choose', pickerChoice(chosen.value));
  open.value = false;
};
const caption = (media: (typeof medias.value)[number]): string => {
  if (searching.value) return pathLabel(media.folderPath, t('media.explorer.root'));
  return media.type === 'file' ? `${media.extension.toUpperCase()}, ${formatSize(media.size, bootstrap.locale)}` : '';
};

// Chaque ouverture repart de la racine, sans choix
watch(
  open,
  (value) => {
    if (!value) return;
    term.value = '';
    picker.choose(null);
    if (path.value.length || picker.search.value) picker.openFolder(null);
    else void picker.load();
  },
  { immediate: true }
);
onBeforeUnmount(() => window.clearTimeout(timer));
</script>

<template>
  <UiDialog v-model:open="open" :title="labels.title" size="xl">
    <div class="flex flex-wrap items-center gap-x-4 gap-y-2.5">
      <p v-if="searching" class="m-0 min-w-0 flex-[1_1_240px] truncate text-sm font-semibold">
        {{ t('media.explorer.results_title', { search: picker.search.value }) }}
      </p>
      <nav
        v-else
        class="flex min-w-0 flex-[1_1_240px] flex-wrap items-baseline gap-x-1 text-sm font-semibold"
        :aria-label="t('media.picker.path_label')"
      >
        <template v-if="path.length">
          <button
            type="button"
            class="ui-ring -mx-1 rounded-md px-1 font-medium text-fg-subtle hover:bg-primary-soft hover:text-primary"
            @click="openFolder(null)"
          >
            {{ t('media.explorer.root') }}
          </button>
          <template v-for="(crumb, index) in path" :key="crumb.id">
            <span class="px-0.5 font-normal text-line-strong" aria-hidden="true">/</span>
            <span v-if="index === path.length - 1" aria-current="page">{{ crumb.name }}</span>
            <button
              v-else
              type="button"
              class="ui-ring -mx-1 rounded-md px-1 font-medium text-fg-subtle hover:bg-primary-soft hover:text-primary"
              @click="openFolder(crumb)"
            >
              {{ crumb.name }}
            </button>
          </template>
        </template>
        <span v-else aria-current="page">{{ t('media.explorer.root') }}</span>
      </nav>
      <div class="relative w-full max-w-[280px] flex-[1_1_200px]">
        <UiIcon
          name="search"
          class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-fg-subtle"
        />
        <input
          v-model="term"
          type="search"
          autocomplete="off"
          :placeholder="labels.search"
          :aria-label="labels.search"
          :class="[CONTROL_CLASSES, 'h-8 pr-3 pl-9 text-sm']"
          @input="onSearch"
          @keydown.esc.stop="((term = ''), onSearch())"
        />
      </div>
      <UiButton v-if="upload" size="sm" icon="upload" @click="fileDrop?.open()">
        {{ labels.upload }}
      </UiButton>
    </div>

    <ul v-if="uploads.length" class="m-0 grid list-none gap-2 p-0" :aria-label="t('media.upload.label')">
      <li v-for="item in uploads" :key="item.id" class="grid gap-1 rounded-md bg-surface px-3 py-2 text-[13px]">
        <span class="flex items-center gap-2">
          <span class="min-w-0 flex-1 truncate font-medium">{{ item.file.name }}</span>
          <UiButton
            v-if="item.status === 'error' && item.retry"
            size="sm"
            variant="ghost"
            icon="refresh"
            @click="upload!.retry(item)"
          >
            {{ t('media.upload.retry') }}
          </UiButton>
          <UiButton
            v-if="item.status === 'duplicate'"
            size="sm"
            variant="ghost"
            icon="upload"
            @click="upload!.addDuplicate(item)"
          >
            {{ t('media.upload.duplicate_add') }}
          </UiButton>
          <UiButton
            v-if="item.status === 'error' || item.status === 'duplicate'"
            size="sm"
            variant="ghost"
            icon="close"
            :aria-label="t('media.upload.close')"
            @click="upload!.dismiss(item)"
          />
        </span>
        <UiProgress
          v-if="item.status === 'run' || item.status === 'wait'"
          :value="item.progress"
          :label="t('media.upload.progress_label', { name: item.file.name })"
        />
        <span v-else-if="item.status === 'duplicate'" class="text-warning">{{
          t('media.upload.duplicate_unknown')
        }}</span>
        <span v-else-if="item.error" class="text-danger">{{ item.error }}</span>
      </li>
    </ul>

    <UiFileDrop ref="fileDrop" :accept="accept" :disabled="!upload" @files="({ files }) => picker.addFiles(files)">
      <template #overlay>{{
        t('media.explorer.drop', { folder: path[path.length - 1]?.name ?? t('media.explorer.root') })
      }}</template>
      <div
        class="h-[min(56dvh,520px)] overflow-y-auto rounded-md border border-line p-4"
        :aria-busy="loading || undefined"
      >
        <UiSkeleton v-if="loading && empty" variant="block" />
        <UiEmptyState v-else-if="empty" :title="searching ? labels.emptySearch : labels.empty" />
        <template v-else>
          <ul
            v-if="folders.length"
            class="m-0 mb-4 grid list-none grid-cols-[repeat(auto-fill,minmax(150px,1fr))] gap-2.5 p-0"
            :aria-label="t('media.explorer.folders')"
          >
            <li v-for="folder in folders" :key="folder.id">
              <button
                type="button"
                class="ui-ring flex w-full items-center gap-2.5 rounded-md border border-line bg-bg px-3 py-2.5 text-left text-[13px] font-[550] hover:border-line-strong hover:bg-surface-hover"
                @click="openFolder(folder)"
              >
                <UiIcon name="folder" class="size-4 shrink-0 text-fg-subtle" />
                <span class="min-w-0 flex-1 truncate">{{ folder.name }}</span>
              </button>
            </li>
          </ul>
          <ul
            v-if="medias.length"
            class="m-0 flex list-none flex-wrap gap-3 p-0 after:flex-[10_1_0] after:content-['']"
            :aria-label="t('media.explorer.medias')"
          >
            <li
              v-for="media in medias"
              :key="media.id"
              class="group min-w-0"
              :style="{
                flex: `${mediaRatio(media)} 1 calc(${mediaRatio(media)} * 120px)`,
                maxWidth: `calc(${mediaRatio(media)} * 240px)`,
              }"
              :data-selected="chosen?.id === media.id || undefined"
            >
              <button
                type="button"
                class="ui-ring grid w-full cursor-pointer gap-1.5 rounded-md text-left"
                :aria-pressed="chosen?.id === media.id"
                @click="picker.choose(media)"
                @dblclick="(picker.choose(media), submit())"
              >
                <span
                  class="relative grid place-items-center overflow-hidden rounded-md bg-surface shadow-[inset_0_0_0_1px_rgb(17_17_20/0.06)]"
                  :class="chosen?.id === media.id && 'bg-primary-soft! shadow-[inset_0_0_0_2px_var(--primary)]!'"
                  :style="{ aspectRatio: mediaRatio(media) }"
                >
                  <MediaThumb :media="media" />
                  <span
                    v-if="chosen?.id === media.id"
                    class="absolute top-2 left-2 grid size-6 place-items-center rounded-full bg-primary text-on-primary"
                    aria-hidden="true"
                  >
                    <UiIcon name="check" class="size-4" />
                  </span>
                </span>
                <span class="grid min-w-0 gap-px px-0.5">
                  <span class="truncate text-[13px] font-[550]">{{ media.title }}</span>
                  <span v-if="media.duration !== null" class="sr-only">{{
                    t('media.explorer.duration', { duration: formatDuration(media.duration) })
                  }}</span>
                  <small v-if="caption(media)" class="truncate text-xs text-fg-subtle">{{ caption(media) }}</small>
                </span>
              </button>
            </li>
          </ul>
          <div v-if="hasMore" class="mt-5 flex flex-col items-center gap-1.5">
            <UiButton size="sm" :loading="loadingMore" @click="more()">
              {{ t('media.explorer.more', { count: Math.min(24, total - medias.length) }) }}
            </UiButton>
            <span class="text-[12.5px] text-fg-subtle tabular-nums">
              {{ t('media.explorer.shown', { shown: medias.length, total }) }}
            </span>
          </div>
        </template>
      </div>
    </UiFileDrop>

    <template #footer>
      <p class="m-0 mr-auto min-w-0 self-center truncate text-[13px] text-fg-muted" aria-live="polite">
        <template v-if="chosen">{{ t('media.picker.chosen', { title: chosen.title }) }}</template>
        <template v-else>{{ labels.hint }}</template>
      </p>
      <UiButton size="sm" icon="close" @click="open = false">{{ t('media.picker.cancel') }}</UiButton>
      <UiButton variant="primary" size="sm" icon="check" :disabled="!chosen" @click="submit">
        {{ t('media.picker.submit') }}
      </UiButton>
    </template>
  </UiDialog>
</template>
