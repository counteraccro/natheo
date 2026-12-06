<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Onglet Référencement : aperçu dans un moteur de recherche et métas de la langue affichée
 */
import { computed } from 'vue';
import { UiField, UiInput, UiTextarea } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import { PAGE_LIMITS } from '@/vue/Composables/Admin/Page/pageContent';
import { usePageEditor } from '@/vue/Composables/Admin/Page/usePageEditor';

const { t, bootstrap } = useAdminContext();
const { editor, locale, localeIndex } = usePageEditor();
const form = computed(() => editor.form.value!);
const readonly = computed(() => editor.readOnly.value);
const translation = computed(() => form.value.translations[localeIndex.value]);
const metas = computed(() => translation.value.metas);
const path = computed(() => `translations[${localeIndex.value}].metas`);
const language = computed(() => localeName(locale.value, bootstrap.locale));
const address = computed(
  () => `${window.location.host}/${locale.value}/${form.value.category}/${translation.value.slug || '…'}`
);
</script>

<template>
  <div class="flex flex-col gap-5">
    <div class="rounded-md border border-line bg-surface px-4 py-3" :aria-label="t('page.seo.preview')" role="group">
      <cite class="block truncate text-xs text-fg-muted not-italic">{{ address }}</cite>
      <strong class="block truncate text-base font-[650] text-primary">
        {{ translation.title || t('page.content.title_placeholder') }}
      </strong>
      <p class="m-0 line-clamp-2 text-sm text-fg-muted">{{ metas.description || t('page.seo.preview_empty') }}</p>
    </div>
    <UiField
      :label="t('page.seo.description', { locale: language })"
      :name="`${path}.description`"
      :help="t('page.seo.description_help')"
    >
      <UiTextarea
        v-model="metas.description"
        :rows="3"
        :maxlength="PAGE_LIMITS.description"
        :counter="true"
        :disabled="readonly"
      />
    </UiField>
    <UiField :label="t('page.seo.keywords')" :name="`${path}.keywords`" :help="t('page.seo.keywords_help')">
      <UiInput v-model="metas.keywords" :maxlength="PAGE_LIMITS.keywords" :disabled="readonly" />
    </UiField>
    <div class="grid gap-5 md:grid-cols-2">
      <UiField :label="t('page.seo.author')" :name="`${path}.author`">
        <UiInput v-model="metas.author" :maxlength="PAGE_LIMITS.meta" :disabled="readonly" />
      </UiField>
      <UiField :label="t('page.seo.copyright')" :name="`${path}.copyright`">
        <UiInput v-model="metas.copyright" :maxlength="PAGE_LIMITS.meta" :disabled="readonly" />
      </UiField>
    </div>
  </div>
</template>
