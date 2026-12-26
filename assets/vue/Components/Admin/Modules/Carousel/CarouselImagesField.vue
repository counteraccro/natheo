<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Images d'un carrousel dans son formulaire : choix dans la médiathèque, envoi dans le dossier des carrousels, ordre et
 * légendes par langue ; tout est enregistré avec le formulaire
 */
import { computed, defineAsyncComponent, nextTick, onBeforeUnmount, ref, useTemplateRef } from 'vue';
import { UiAlert, UiButton, UiField, UiFileDrop, UiIcon, UiTabs } from '@ui';
import CarouselImageList from '@admin/Modules/Carousel/CarouselImageList.vue';
import MediaUploadRows from '@admin/Modules/Media/MediaUploadRows.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useFormContext } from '@/vue/Composables/Admin/Ui/formContext';
import { localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import { acceptsFile, canPickMedia } from '@/vue/Composables/Admin/Media/useMediaPicker';
import { FOLDER_COLLECTION } from '@/vue/Composables/Admin/Media/useMediaExplorer';
import { createCarouselUpload } from '@/vue/Composables/Admin/Carousel/useCarouselUpload';
import {
  CAROUSEL_MAX_IMAGES,
  captionCount,
  carouselImage,
  moveImage,
  withCaption,
} from '@/vue/Composables/Admin/Carousel/carouselImages';
import { notify } from '@/vue/Composables/Global/toast';
import type { FormScreenState } from '@/ts/Admin/Screen/FormScreen.type';
import type { AdminCarousel, AdminCarouselImage } from '@/ts/Admin/Api/AdminCarousel.type';
import type { AdminMedia } from '@/ts/Admin/Api/AdminMedia.type';

const MediaPickerDialog = defineAsyncComponent(() => import('@admin/Modules/Media/Picker/MediaPickerDialog.vue'));

const props = defineProps<{
  data: Partial<AdminCarousel>;
  screen: FormScreenState<AdminCarousel>;
  images?: AdminCarouselImage[];
}>();
const emit = defineEmits<{ 'update:images': [AdminCarouselImage[]] }>();

const context = useAdminContext();
const { t, bootstrap, can, translator } = context;
translator.loadDomain('media').catch(() => undefined);
const form = useFormContext();
const { canEdit, activeLocale, locales } = props.screen;

// Lues dans les données : plusieurs envois finis ensemble s'ajoutent l'un après l'autre
const current = (): AdminCarouselImage[] => props.data.images ?? [];
const count = computed(() => current().length);
const tabs = locales.map((code) => ({ id: code, label: localeName(code, bootstrap.locale) }));
const canPick = canPickMedia(context);
const canAdd = computed(() => canEdit.value && canPick);
const canSend = can.canOperation('admin_media_post');
const folder = bootstrap.options.carouselFolder;

const root = useTemplateRef<HTMLElement>('root');
const fileDrop = useTemplateRef<InstanceType<typeof UiFileDrop>>('fileDrop');
const pickerOpen = ref(false);
const announcement = ref('');

/** Les erreurs portent le rang des images : un changement de la liste les périme */
const write = (images: AdminCarouselImage[]): void => {
  if (form) {
    Object.keys(form.errors.all.value)
      .filter((path) => path === 'images' || path.startsWith('images['))
      .forEach((path) => form.errors.clear(path));
  }
  emit('update:images', images);
};

const notifyFull = (media: AdminMedia): void => {
  notify('warning', t('carousel.images.not_added', { title: media.title, max: CAROUSEL_MAX_IMAGES }));
};

/** Rang d'envoi des médias ajoutés, pour garder l'ordre des fichiers choisis */
const ranks = new Map<number, number>();
const onImage = (media: AdminMedia, rank: number): void => {
  const images = [...current()];
  if (images.some((image) => image.media.id === media.id)) {
    notify('info', t('carousel.images.already_in', { title: media.title }));
    return;
  }
  if (images.length >= CAROUSEL_MAX_IMAGES) {
    notifyFull(media);
    return;
  }
  ranks.set(media.id, rank);
  const before = images.findIndex((image) => (ranks.get(image.media.id) ?? 0) > rank);
  images.splice(before === -1 ? images.length : before, 0, carouselImage(media, locales));
  write(images);
  announcement.value = t('carousel.images.added', { count: 1 });
};
const sender = createCarouselUpload({
  api: context.api,
  t,
  limits: bootstrap.options.media,
  locale: bootstrap.locale,
  folderIri: (id) => (id === null ? null : props.screen.iri(FOLDER_COLLECTION, id)),
  folderName: folder,
  canCreateFolder: can.canOperation('admin_media_folder_post'),
  onImage,
  onFolderCreated: () => notify('success', t('carousel.images.folder_created', { folder })),
  onFolderMissing: () => notify('warning', t('carousel.images.folder_missing', { folder })),
});
const { upload } = sender;
/** Fichiers acceptés dont le dossier n'est pas encore connu */
const preparing = ref(0);
const waiting = computed(
  () => preparing.value + upload.items.filter((item) => item.status === 'wait' || item.status === 'run').length
);
const room = computed(() => Math.max(0, CAROUSEL_MAX_IMAGES - count.value - waiting.value));

const onFiles = async (files: File[]): Promise<void> => {
  const pictures = files.filter((file) => acceptsFile(file, 'img'));
  const refused = files.length - pictures.length;
  if (refused > 0) notify('warning', t('carousel.images.not_images', { count: refused }));
  const kept = pictures.slice(0, room.value);
  if (kept.length < pictures.length) notify('warning', t('carousel.images.max_reached', { max: CAROUSEL_MAX_IMAGES }));
  if (kept.length === 0) return;
  preparing.value += kept.length;
  await sender.send(kept).finally(() => (preparing.value -= kept.length));
};
const onChosen = async (medias: AdminMedia[]): Promise<void> => {
  const index = count.value;
  // Un envoi fini pendant le choix a pu ajouter l'une des images ou prendre les dernières places
  const missing = medias.filter((media) => !current().some((image) => image.media.id === media.id));
  const added = missing.slice(0, CAROUSEL_MAX_IMAGES - index);
  missing.slice(added.length).forEach(notifyFull);
  if (added.length === 0) return;
  write([...current(), ...added.map((media) => carouselImage(media, locales))]);
  announcement.value = t('carousel.images.added', { count: added.length });
  await nextTick();
  root.value?.querySelectorAll<HTMLElement>('[data-carousel-image]')[index]?.querySelector('input')?.focus();
};
const onMove = (from: number, to: number): void => {
  const title = current()[from]?.media.title ?? '';
  write(moveImage(current(), from, to));
  announcement.value = t('carousel.images.moved', { title, position: to + 1, total: count.value });
};
const onRemove = async (index: number): Promise<void> => {
  const title = current()[index]?.media.title ?? '';
  write(current().filter((_, position) => position !== index));
  announcement.value = t('carousel.images.removed', { title });
  await nextTick();
  if (count.value === 0) root.value?.querySelector<HTMLElement>('[data-carousel-pick]')?.focus();
};

onBeforeUnmount(() => {
  if (waiting.value > 0) notify('info', t('carousel.images.upload_left', { count: waiting.value, folder }));
});
</script>

<template>
  <div ref="root" class="@container">
    <UiField :label="t('carousel.editor.section_images')" name="images" hide-label>
      <template #default="{ id }">
        <UiFileDrop
          :id="id"
          role="group"
          tabindex="-1"
          :aria-labelledby="`${id}-label`"
          ref="fileDrop"
          accept="image/*"
          :disabled="!canAdd || !canSend || room === 0"
          @files="({ files }) => onFiles(files)"
        >
          <template #overlay>{{ t('carousel.images.drop', { folder }) }}</template>
          <div class="grid gap-3.5">
            <UiAlert v-if="canEdit && !canPick" variant="info">{{ t('carousel.images.media_disabled') }}</UiAlert>

            <div v-if="count" class="flex flex-wrap items-center gap-2">
              <span class="flex-[1_0_auto] text-sm text-fg-subtle tabular-nums">
                {{ t('carousel.images.count', { count, max: CAROUSEL_MAX_IMAGES }) }}
              </span>
              <span v-if="canAdd" class="flex flex-wrap gap-2">
                <UiButton size="sm" icon="image" data-carousel-pick :disabled="room === 0" @click="pickerOpen = true">
                  {{ t('carousel.images.pick') }}
                </UiButton>
                <UiButton v-if="canSend" size="sm" icon="upload" :disabled="room === 0" @click="fileDrop?.open()">
                  {{ t('carousel.images.send') }}
                </UiButton>
              </span>
            </div>
            <div
              v-else-if="canAdd"
              class="grid justify-items-center gap-1 rounded-lg border-2 border-dashed border-line-strong px-5 py-10 text-center text-sm text-fg-muted"
            >
              <UiIcon name="image" class="mb-1 size-6 text-primary" />
              <b class="text-[14px] font-[650] text-fg">{{ t('carousel.images.empty_title') }}</b>
              <span v-if="canSend">{{ t('carousel.images.empty_text', { folder }) }}</span>
              <span class="mt-3 flex flex-wrap justify-center gap-2">
                <UiButton size="sm" icon="image" data-carousel-pick @click="pickerOpen = true">
                  {{ t('carousel.images.pick') }}
                </UiButton>
                <UiButton v-if="canSend" size="sm" icon="upload" @click="fileDrop?.open()">
                  {{ t('carousel.images.send') }}
                </UiButton>
              </span>
            </div>
            <p v-else class="m-0 text-sm text-fg-subtle">{{ t('carousel.images.none') }}</p>

            <UiTabs v-if="count" v-model="activeLocale" :tabs="tabs" :label="t('carousel.images.captions_label')">
              <template #tab="{ tab }">
                {{ tab.label }}
                <span class="text-xs font-medium text-fg-subtle tabular-nums">
                  <span class="sr-only">{{ t('carousel.images.captions_filled') }}</span>
                  {{ captionCount(images ?? [], tab.id) }}/{{ count }}
                </span>
              </template>
              <template v-for="tab in tabs" :key="tab.id" #[tab.id]>
                <CarouselImageList
                  v-if="tab.id === activeLocale"
                  :images="images ?? []"
                  :locale="tab.id"
                  :language="tab.label"
                  :read-only="!canEdit"
                  @move="onMove"
                  @remove="onRemove"
                  @caption="(index, caption) => emit('update:images', withCaption(current(), index, tab.id, caption))"
                />
              </template>
            </UiTabs>

            <MediaUploadRows :upload="upload" />
            <p
              v-if="count && canAdd && canSend && room > 0"
              class="m-0 rounded-lg border-2 border-dashed border-line-strong p-4 text-center text-[13px] text-fg-muted"
            >
              {{ t('carousel.images.drop_hint', { folder }) }}
            </p>
          </div>
        </UiFileDrop>
      </template>
    </UiField>
    <p class="sr-only" aria-live="polite">{{ announcement }}</p>
    <MediaPickerDialog
      v-if="canAdd"
      v-model:open="pickerOpen"
      type="img"
      :locale="bootstrap.locale"
      multiple
      :taken="(images ?? []).map((image) => image.media.id)"
      :max="room"
      @choose-many="onChosen"
    />
  </div>
</template>
