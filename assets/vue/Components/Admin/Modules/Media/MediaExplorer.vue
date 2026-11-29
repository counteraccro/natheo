<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écran de la médiathèque : colonne des dossiers, planche ou liste de l'endroit affiché, panneau du média ouvert,
 * dépôt de fichiers, sélection et file d'envoi
 */
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { AdminPageHeader, UiButton, UiEmptyState, UiFileDrop, UiSkeleton, type FileDropPayload } from '@ui';
import MediaBulkBar from '@admin/Modules/Media/MediaBulkBar.vue';
import MediaFolderDialog from '@admin/Modules/Media/MediaFolderDialog.vue';
import MediaFolderRail from '@admin/Modules/Media/MediaFolderRail.vue';
import MediaInspector from '@admin/Modules/Media/MediaInspector.vue';
import MediaList from '@admin/Modules/Media/MediaList.vue';
import MediaMoveDialog from '@admin/Modules/Media/MediaMoveDialog.vue';
import MediaPlate from '@admin/Modules/Media/MediaPlate.vue';
import MediaToolbar from '@admin/Modules/Media/MediaToolbar.vue';
import MediaUploadTray from '@admin/Modules/Media/MediaUploadTray.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useConfirm } from '@/vue/Composables/Admin/useConfirm';
import { provideMediaScreen } from '@/vue/Composables/Admin/Media/mediaScreen';
import { MEDIA_COLLECTION, useMediaExplorer } from '@/vue/Composables/Admin/Media/useMediaExplorer';
import { createMediaActions } from '@/vue/Composables/Admin/Media/useMediaActions';
import { createMediaDrag } from '@/vue/Composables/Admin/Media/useMediaDrag';
import { createMediaUpload } from '@/vue/Composables/Admin/Media/useMediaUpload';
import { notifyResourceChange, onResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';
import type { MediaKey } from '@/vue/Composables/Admin/Media/mediaFormat';
import type { AdminMediaFolder } from '@/ts/Admin/Api/AdminMedia.type';

const { t, api, bootstrap, can } = useAdminContext();
const { confirm } = useConfirm();
const explorer = useMediaExplorer();
const actions = createMediaActions({ api, t, confirm, explorer, apiPrefix: bootstrap.api.prefix });
const drag = createMediaDrag({
  selected: () => explorer.selected.value,
  subtreeIds: (folder) => explorer.subtreeIds(folder),
  onMove: (keys, folder) => void actions.move(keys, folder),
  onTrash: (keys) => void actions.trash(keys),
});
let refreshTimer = 0;
const upload = createMediaUpload({
  api,
  t,
  limits: bootstrap.options.media,
  locale: bootstrap.locale,
  folderIri: actions.folderIri,
  onUploaded(media) {
    notifyResourceChange(MEDIA_COLLECTION, { ids: [media.id], source: explorer });
    // Plusieurs fichiers terminés de près ne relisent l'endroit qu'une fois
    window.clearTimeout(refreshTimer);
    refreshTimer = window.setTimeout(() => void explorer.refresh(), 400);
  },
});

const folderDialog = ref(false);
const editedFolder = ref<AdminMediaFolder | null>(null);
const moveDialog = ref(false);
const movedKeys = ref<MediaKey[]>([]);
const fileDrop = ref<InstanceType<typeof UiFileDrop> | null>(null);
const canCreate = can.canOperation('admin_media_post');

provideMediaScreen({
  explorer,
  actions,
  drag,
  upload,
  editFolder(folder) {
    editedFolder.value = folder;
    folderDialog.value = true;
  },
  moveTo(keys) {
    movedKeys.value = keys;
    moveDialog.value = true;
  },
  chooseFiles: () => fileDrop.value?.open(),
  canCreate,
});

const { place, loading, folders, medias, total, hasMore, loadingMore } = explorer;
const empty = computed(() => !loading.value && folders.value.length === 0 && medias.value.length === 0);
const emptyText = computed(() => {
  if (place.value.trash) return t('media.explorer.empty_trash_text');
  if (place.value.missingAlt) return t('media.explorer.empty_alt_text');
  if (place.value.search) return t('media.explorer.empty_search_text');
  return t('media.explorer.empty_folder_text');
});
const remaining = computed(() => Math.min(24, total.value - medias.value.length));
const dropFolderName = (target: HTMLElement | null): string => {
  const id = target?.dataset.dropFolder;
  if (id === undefined) return explorer.currentFolder.value?.name ?? t('media.explorer.root');
  return id === '' ? t('media.explorer.root') : (explorer.folderById(Number(id))?.name ?? '');
};

const onFiles = ({ files, target }: FileDropPayload): void => {
  const id = target?.dataset.dropFolder;
  upload.add(files, id === undefined ? place.value.folder : id === '' ? null : Number(id));
};

// Écritures du panneau : l'endroit affiché est relu
const stop = onResourceChange(MEDIA_COLLECTION, (change) => {
  if (change.source !== explorer) void explorer.refresh();
});
onBeforeUnmount(() => {
  stop();
  window.clearTimeout(refreshTimer);
});
onMounted(() => void explorer.load());
</script>

<template>
  <AdminPageHeader :title="t('media.index.title')" :description="t('media.index.description')" icon="image" />

  <UiFileDrop
    ref="fileDrop"
    class="mt-6"
    :accept="upload.accept"
    :hint="upload.hint"
    :disabled="place.trash || !canCreate"
    target-selector="[data-drop-folder]"
    @files="onFiles"
  >
    <template #overlay="{ target }">{{ t('media.explorer.drop', { folder: dropFolderName(target) }) }}</template>
    <div
      class="grid min-h-[calc(100vh-210px)] overflow-clip rounded-xl border border-line bg-bg shadow-panel max-[1100px]:grid-cols-1"
      :class="place.media === null ? 'grid-cols-[236px_minmax(0,1fr)]' : 'grid-cols-[236px_minmax(0,1fr)_392px]'"
    >
      <MediaFolderRail class="rounded-l-xl max-[1100px]:hidden" />
      <section
        class="@container relative flex min-w-0 flex-col"
        :aria-label="t('media.explorer.label')"
        :aria-busy="loading || undefined"
      >
        <MediaToolbar />
        <div
          class="relative flex-1 px-6 pt-[18px] pb-10"
          :data-selecting="explorer.selected.value.size > 0 || undefined"
        >
          <UiSkeleton v-if="loading && medias.length === 0 && folders.length === 0" variant="block" />
          <UiEmptyState v-else-if="empty" :title="emptyText">
            <UiButton
              v-if="!place.trash && !place.search && !place.missingAlt && canCreate"
              size="sm"
              variant="primary"
              icon="upload"
              @click="fileDrop?.open()"
            >
              {{ t('media.explorer.add_files') }}
            </UiButton>
          </UiEmptyState>
          <template v-else>
            <MediaList v-if="place.view === 'list'" />
            <MediaPlate v-else />
            <div v-if="hasMore" class="mt-7 flex flex-col items-center gap-1.5">
              <UiButton size="sm" :loading="loadingMore" @click="explorer.loadMore()">
                {{ t('media.explorer.more', { count: remaining }) }}
              </UiButton>
              <span class="text-[12.5px] text-fg-subtle tabular-nums">
                {{ t('media.explorer.shown', { shown: medias.length, total }) }}
              </span>
            </div>
          </template>
        </div>
      </section>
      <MediaInspector
        v-if="place.media !== null"
        :key="place.media"
        :id="place.media"
        class="sticky top-3 max-h-[calc(100vh-136px)] self-start rounded-r-xl"
      />
    </div>
  </UiFileDrop>

  <MediaBulkBar />
  <MediaUploadTray />
  <MediaFolderDialog v-model:open="folderDialog" :folder="editedFolder" />
  <MediaMoveDialog v-model:open="moveDialog" :keys="movedKeys" />
</template>
