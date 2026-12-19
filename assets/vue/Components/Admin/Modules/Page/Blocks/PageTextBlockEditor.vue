<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Éditeur d'un bloc texte : Markdown de la langue affichée dans l'éditeur de texte du back-office
 */
import { computed } from 'vue';
import { UiField, UiTextEditor } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import { usePageEditor } from '@/vue/Composables/Admin/Page/usePageEditor';
import type { AdminPageBlock, AdminPageTextBlock } from '@/ts/Admin/Api/AdminPage.type';

const props = defineProps<{ block: AdminPageBlock; index: number; readonly: boolean }>();

const { t, bootstrap } = useAdminContext();
const { locale, localeIndex } = usePageEditor();
const text = computed(() => (props.block.content as AdminPageTextBlock).translations[localeIndex.value]);
</script>

<template>
  <UiField
    v-if="text"
    :label="t('page.block.text_label', { slot: block.slot, locale: localeName(locale, bootstrap.locale) })"
    :name="`blocks[${index}].content.translations[${localeIndex}].locale`"
    hide-label
  >
    <UiTextEditor
      :key="`${block.slot}-${locale}`"
      v-model="text.text"
      preset="full"
      :rows="14"
      :lang="locale"
      :readonly="readonly"
    />
  </UiField>
</template>
