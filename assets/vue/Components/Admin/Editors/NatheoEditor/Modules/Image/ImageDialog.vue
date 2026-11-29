<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fenêtre de l'image de Natheo-Editor : image de la médiathèque ou adresse autorisée, texte alternatif, taille et
 * alignement, image sélectionnée modifiée
 */
import { defineAsyncComponent, inject, nextTick, ref, useId } from 'vue';
import { UiButton, UiDialog, UiField, UiInput, UiSelect, type SelectOption } from '@ui';
import { ADMIN_CONTEXT } from '@/vue/Composables/Admin/useAdminContext';
import { canPickMedia, type MediaPickerChoice } from '@/vue/Composables/Admin/Media/useMediaPicker';
import { IMAGE_SIZE_LABELS } from '@/vue/Composables/Admin/Editor/NatheoEditor/imageNodeView';
import { isAllowedImage } from '@/vue/Composables/Admin/Editor/NatheoEditor/natheoEditorUrls';
import type { NatheoEditorDialogProps } from '@/ts/Admin/Editor/NatheoEditor/NatheoEditor.type';

const props = defineProps<NatheoEditorDialogProps>();
const emit = defineEmits<{ close: [] }>();

const MediaPickerDialog = defineAsyncComponent(() => import('@admin/Modules/Media/Picker/MediaPickerDialog.vue'));

const context = inject(ADMIN_CONTEXT, null);
const pickable = canPickMedia(context);
const lang = props.lang ?? context?.bootstrap.defaultLocale ?? 'fr';
const language = new Intl.DisplayNames([context?.bootstrap.locale ?? lang], { type: 'language' }).of(lang) ?? lang;
const formId = `natheo-editor-image-${useId()}`;
const open = ref(true);
const picking = ref(false);
const existing = props.editor.isActive('image');
const attributes = existing ? props.editor.getAttributes('image') : {};
const src = ref<string>(String(attributes.src ?? ''));
const alt = ref<string>(String(attributes.alt ?? ''));
const size = ref<string>(String(attributes.size ?? ''));
const align = ref<string>(String(attributes.align ?? ''));
const chosen = ref<MediaPickerChoice | null>(null);

const sizes: SelectOption[] = [
  { value: '', label: props.t('admin_ui.natheo_editor.image_size.original') },
  { value: 'small', label: props.t(IMAGE_SIZE_LABELS.small) },
  { value: 'medium', label: props.t(IMAGE_SIZE_LABELS.medium) },
  { value: 'large', label: props.t(IMAGE_SIZE_LABELS.large) },
  { value: 'full', label: props.t(IMAGE_SIZE_LABELS.full) },
];
const aligns: SelectOption[] = [
  { value: '', label: props.t('admin_ui.natheo_editor.image_align.none') },
  { value: 'left', label: props.t('admin_ui.natheo_editor.image_align.left') },
  { value: 'center', label: props.t('admin_ui.natheo_editor.image_align.center') },
  { value: 'right', label: props.t('admin_ui.natheo_editor.image_align.right') },
];
const error = ref<string>();

const onChoose = async (choice: MediaPickerChoice): Promise<void> => {
  chosen.value = choice;
  src.value = choice.url;
  alt.value = choice.alt;
  error.value = undefined;
  await nextTick();
  document.querySelector<HTMLInputElement>(`#${formId} [data-alt]`)?.focus();
};

const submit = (): void => {
  const url = src.value.trim();
  if (!isAllowedImage(url)) {
    error.value = props.t('admin_ui.natheo_editor.image_dialog.error');
    return;
  }
  const image = { src: url, alt: alt.value.trim(), size: size.value || null, align: align.value || null };
  const chain = props.editor.chain().focus();
  if (existing) chain.updateAttributes('image', image);
  else chain.insertContent({ type: 'image', attrs: image });
  chain.run();
  open.value = false;
};
</script>

<template>
  <UiDialog
    v-model:open="open"
    :title="
      existing
        ? t('admin_ui.natheo_editor.image_dialog.title_edit')
        : t('admin_ui.natheo_editor.image_dialog.title_new')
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
            class="size-14 shrink-0 rounded-sm bg-surface object-cover"
          />
          <span class="grid min-w-0 flex-1 gap-0.5">
            <b class="truncate text-[13.5px] font-semibold">{{ chosen.title }}</b>
            <small v-if="chosen.width && chosen.height" class="text-xs text-fg-subtle tabular-nums">
              {{ chosen.width }} × {{ chosen.height }}
            </small>
          </span>
          <UiButton size="sm" icon="image" @click="picking = true">
            {{ t('admin_ui.natheo_editor.image_dialog.change') }}
          </UiButton>
        </div>
        <template v-else>
          <UiButton icon="image" autofocus @click="picking = true">
            {{ t('admin_ui.natheo_editor.image_dialog.pick') }}
          </UiButton>
          <p class="m-0 flex items-center gap-3 text-xs text-fg-subtle" aria-hidden="true">
            <span class="h-px flex-1 bg-line" />{{ t('admin_ui.natheo_editor.image_dialog.or') }}
            <span class="h-px flex-1 bg-line" />
          </p>
        </template>
      </template>
      <UiField :label="t('admin_ui.natheo_editor.image_dialog.url')" :error="error" required>
        <UiInput
          v-model="src"
          :autofocus="!pickable"
          :readonly="chosen !== null"
          @update:model-value="error = undefined"
        />
      </UiField>
      <UiField
        :label="t('admin_ui.natheo_editor.image_dialog.alt')"
        :help="
          chosen
            ? t('admin_ui.natheo_editor.image_dialog.alt_help_media', { language })
            : t('admin_ui.natheo_editor.image_dialog.alt_help')
        "
      >
        <UiInput v-model="alt" data-alt />
      </UiField>
      <div class="grid gap-4 sm:grid-cols-2">
        <UiField :label="t('admin_ui.natheo_editor.image_dialog.size')">
          <UiSelect v-model="size" :options="sizes" data-size />
        </UiField>
        <UiField :label="t('admin_ui.natheo_editor.image_dialog.align')">
          <UiSelect v-model="align" :options="aligns" data-align />
        </UiField>
      </div>
    </form>
    <template #footer>
      <UiButton size="sm" icon="close" @click="open = false">
        {{ t('admin_ui.natheo_editor.image_dialog.cancel') }}
      </UiButton>
      <UiButton type="submit" variant="primary" size="sm" icon="image" :form="formId">
        {{
          existing
            ? t('admin_ui.natheo_editor.image_dialog.submit_edit')
            : t('admin_ui.natheo_editor.image_dialog.submit_new')
        }}
      </UiButton>
    </template>
  </UiDialog>
  <MediaPickerDialog v-if="pickable && picking" v-model:open="picking" type="img" :locale="lang" @choose="onChoose" />
</template>
