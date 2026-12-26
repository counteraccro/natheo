<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fenêtre du carrousel de Natheo-Editor : recherche par titre, carrousel sélectionné changé ou inséré au curseur
 */
import { ref } from 'vue';
import { UiButton, UiCombobox, UiDialog, UiField } from '@ui';
import CarouselReferenceSummary from '@admin/Editors/NatheoEditor/Modules/Carousel/CarouselReferenceSummary.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useCarouselChoice } from '@/vue/Composables/Admin/Carousel/useCarouselChoice';
import { useCarouselReferences } from '@/vue/Composables/Admin/Editor/NatheoEditor/carouselReferences';
import { insertCarousel } from '@/vue/Composables/Admin/Editor/NatheoEditor/carouselNode';
import type { NatheoEditorDialogProps } from '@/ts/Admin/Editor/NatheoEditor/NatheoEditor.type';
import type { ComboboxOption } from '@/ts/Admin/Ui/Form/UiCombobox.type';

const props = defineProps<NatheoEditorDialogProps>();
const emit = defineEmits<{ close: [] }>();

const { t } = useAdminContext();
const { search, picked } = useCarouselChoice();
const references = useCarouselReferences();
const open = ref(true);
const existing = props.editor.isActive('carousel');
const initial = existing ? Number(props.editor.getAttributes('carousel').id) : null;
const chosen = ref<number | null>(initial);

const pick = (option: ComboboxOption<number>): void => {
  const carousel = picked(option);
  if (carousel === null) return;
  references.keep(carousel);
  chosen.value = carousel.id;
};

const submit = (): void => {
  if (chosen.value === null) return;
  if (existing) props.editor.chain().focus().updateAttributes('carousel', { id: chosen.value }).run();
  else insertCarousel(props.editor, chosen.value);
  open.value = false;
};
</script>

<template>
  <UiDialog
    v-model:open="open"
    :title="
      existing
        ? t('admin_ui.natheo_editor.carousel_dialog.title_edit')
        : t('admin_ui.natheo_editor.carousel_dialog.title_new')
    "
    @close="emit('close')"
  >
    <div class="grid gap-4">
      <div v-if="chosen !== null" class="rounded-md border border-line p-3" aria-live="polite">
        <CarouselReferenceSummary :id="chosen" />
      </div>
      <UiField :label="chosen === null ? t('carousel.choice.choose') : t('carousel.choice.change')">
        <UiCombobox :search="search" :placeholder="t('carousel.choice.placeholder')" @select="pick" />
      </UiField>
    </div>
    <template #footer>
      <UiButton size="sm" icon="close" @click="open = false">
        {{ t('admin_ui.natheo_editor.carousel_dialog.cancel') }}
      </UiButton>
      <UiButton
        variant="primary"
        size="sm"
        icon="check"
        :disabled="chosen === null || chosen === initial"
        @click="submit"
      >
        {{
          existing
            ? t('admin_ui.natheo_editor.carousel_dialog.submit_edit')
            : t('admin_ui.natheo_editor.carousel_dialog.submit_new')
        }}
      </UiButton>
    </template>
  </UiDialog>
</template>
