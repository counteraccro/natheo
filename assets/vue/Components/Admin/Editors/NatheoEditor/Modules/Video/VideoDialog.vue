<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fenêtre de la vidéo de Natheo-Editor : vidéo de la médiathèque ou adresse (fichier du site, YouTube, Dailymotion),
 * titre obligatoire, vidéo sélectionnée modifiée
 */
import { computed, defineAsyncComponent, inject, nextTick, ref, useId } from 'vue';
import { UiButton, UiDialog, UiField, UiIcon, UiInput } from '@ui';
import { ADMIN_CONTEXT } from '@/vue/Composables/Admin/useAdminContext';
import { canPickMedia, type MediaPickerChoice } from '@/vue/Composables/Admin/Media/useMediaPicker';
import { formatDuration } from '@/vue/Composables/Admin/Media/mediaFormat';
import {
  VIDEO_PROVIDERS,
  videoTitleMarkdown,
  videoTitleText,
} from '@/vue/Composables/Admin/Editor/NatheoEditor/videoNodeView';
import { videoSource } from '@/vue/Composables/Global/videoSource';
import type { NatheoEditorDialogProps } from '@/ts/Admin/Editor/NatheoEditor/NatheoEditor.type';

const props = defineProps<NatheoEditorDialogProps>();
const emit = defineEmits<{ close: [] }>();

const MediaPickerDialog = defineAsyncComponent(() => import('@admin/Modules/Media/Picker/MediaPickerDialog.vue'));

const context = inject(ADMIN_CONTEXT, null);
const pickable = canPickMedia(context);
const lang = props.lang ?? context?.bootstrap.defaultLocale ?? 'fr';
const formId = `natheo-editor-video-${useId()}`;
/** Exemple d'adresse, lié depuis le script : écrit dans le gabarit, « ?v= » trouble vue-tsc */
const urlExample = 'https://www.youtube.com/watch?v=…';
const open = ref(true);
const picking = ref(false);
const existing = props.editor.isActive('video');
const attributes = existing ? props.editor.getAttributes('video') : {};
const rawTitle = String(attributes.title ?? '');
const src = ref<string>(String(attributes.src ?? ''));
const title = ref<string>(videoTitleText(rawTitle));
const chosen = ref<MediaPickerChoice | null>(null);
const urlError = ref<string>();
const titleError = ref<string>();

const source = computed(() => videoSource(src.value));
const sourceLine = computed(() => {
  const found = source.value;
  if (found === null) return '';
  return found.provider === 'file'
    ? props.t('admin_ui.natheo_editor.video_dialog.source_file')
    : props.t('admin_ui.natheo_editor.video_dialog.source_embed', {
        provider: VIDEO_PROVIDERS[found.provider],
        id: found.id ?? '',
      });
});

const onChoose = async (choice: MediaPickerChoice): Promise<void> => {
  chosen.value = choice;
  src.value = choice.url;
  title.value = choice.title;
  urlError.value = undefined;
  titleError.value = undefined;
  await nextTick();
  document.querySelector<HTMLInputElement>(`#${formId} [data-title]`)?.focus();
};

const submit = (): void => {
  const url = src.value.trim();
  const text = title.value.trim();
  urlError.value =
    url === ''
      ? props.t('admin_ui.natheo_editor.video_dialog.url_required')
      : videoSource(url) === null
        ? props.t('admin_ui.natheo_editor.video_dialog.url_invalid')
        : undefined;
  titleError.value = text === '' ? props.t('admin_ui.natheo_editor.video_dialog.title_required') : undefined;
  if (urlError.value || titleError.value) {
    document.querySelector<HTMLInputElement>(`#${formId} [aria-invalid="true"]`)?.focus();
    return;
  }
  // Titre inchangé : écrit tel qu'il était, échappements compris
  const video = { src: url, title: text === videoTitleText(rawTitle) ? rawTitle : videoTitleMarkdown(text) };
  const chain = props.editor.chain().focus();
  if (existing) chain.updateAttributes('video', video);
  else chain.insertContent({ type: 'video', attrs: video });
  chain.run();
  open.value = false;
};
</script>

<template>
  <UiDialog
    v-model:open="open"
    :title="
      existing
        ? t('admin_ui.natheo_editor.video_dialog.title_edit')
        : t('admin_ui.natheo_editor.video_dialog.title_new')
    "
    @close="emit('close')"
  >
    <form :id="formId" class="grid gap-4" novalidate @submit.prevent="submit">
      <template v-if="pickable">
        <div v-if="chosen" class="flex items-center gap-3 rounded-md border border-line p-2.5">
          <img
            v-if="chosen.thumbnailUrl"
            :src="chosen.thumbnailUrl"
            alt=""
            class="h-14 w-20 shrink-0 rounded-sm bg-surface object-cover"
          />
          <span class="grid min-w-0 flex-1 gap-0.5">
            <b class="truncate text-[13.5px] font-semibold">{{ chosen.title }}</b>
            <small v-if="chosen.duration !== null" class="text-xs text-fg-subtle tabular-nums">
              {{ formatDuration(chosen.duration) }}
            </small>
          </span>
          <UiButton size="sm" icon="video" @click="picking = true">
            {{ t('admin_ui.natheo_editor.video_dialog.change') }}
          </UiButton>
        </div>
        <template v-else>
          <UiButton icon="video" :autofocus="!existing" @click="picking = true">
            {{ t('admin_ui.natheo_editor.video_dialog.pick') }}
          </UiButton>
          <p class="m-0 flex items-center gap-3 text-xs text-fg-subtle" aria-hidden="true">
            <span class="h-px flex-1 bg-line" />{{ t('admin_ui.natheo_editor.video_dialog.or') }}
            <span class="h-px flex-1 bg-line" />
          </p>
        </template>
      </template>
      <div class="grid gap-1.5">
        <UiField
          :label="t('admin_ui.natheo_editor.video_dialog.url')"
          :help="t('admin_ui.natheo_editor.video_dialog.url_help')"
          :error="urlError"
          required
        >
          <UiInput
            v-model="src"
            :autofocus="!pickable || existing"
            :readonly="chosen !== null"
            :placeholder="urlExample"
            @update:model-value="urlError = undefined"
          />
        </UiField>
        <p class="m-0 flex min-h-5 items-center gap-1.5 text-sm text-success" aria-live="polite" data-source>
          <template v-if="sourceLine"><UiIcon name="check" class="size-4" />{{ sourceLine }}</template>
        </p>
      </div>
      <UiField
        :label="t('admin_ui.natheo_editor.video_dialog.title')"
        :help="t('admin_ui.natheo_editor.video_dialog.title_help')"
        :error="titleError"
        required
      >
        <UiInput v-model="title" data-title @update:model-value="titleError = undefined" />
      </UiField>
    </form>
    <template #footer>
      <UiButton size="sm" icon="close" @click="open = false">
        {{ t('admin_ui.natheo_editor.video_dialog.cancel') }}
      </UiButton>
      <UiButton type="submit" variant="primary" size="sm" icon="video" :form="formId">
        {{
          existing
            ? t('admin_ui.natheo_editor.video_dialog.submit_edit')
            : t('admin_ui.natheo_editor.video_dialog.submit_new')
        }}
      </UiButton>
    </template>
  </UiDialog>
  <MediaPickerDialog v-if="pickable && picking" v-model:open="picking" type="video" :locale="lang" @choose="onChoose" />
</template>
