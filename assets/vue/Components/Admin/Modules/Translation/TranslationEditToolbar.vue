<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Onglets de langue (clés à traduire en pastille) ; l'onglet ouvert porte la recherche, le filtre et la liste
 */
import { computed } from 'vue';
import { UiBadge, UiSegmentedControl, UiTabs, type SegmentedOption, type TabItem } from '@ui';
import TranslationSearch from '@admin/Modules/Translation/TranslationSearch.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import type {
  TranslationEditor,
  TranslationMessageFilter,
} from '@/vue/Composables/Admin/Translation/useTranslationEditor';

const props = defineProps<{ editor: TranslationEditor }>();

const { t, bootstrap } = useAdminContext();
const tabs = computed<TabItem[]>(() =>
  props.editor.locales.value.map((statistic) => ({
    id: statistic.locale,
    label: localeName(statistic.locale, bootstrap.locale),
  }))
);
const untranslatedOf = (locale: string): number =>
  props.editor.locales.value.find((statistic) => statistic.locale === locale)?.untranslated ?? 0;
const options = computed<SegmentedOption<TranslationMessageFilter>[]>(() => {
  const set = props.editor.set.value;
  const items: SegmentedOption<TranslationMessageFilter>[] = [
    { value: 'all', label: t('translation.edit.filter_all', { count: (set?.total ?? 0) + (set?.orphan ?? 0) }) },
    { value: 'untranslated', label: t('translation.edit.filter_untranslated', { count: set?.untranslated ?? 0 }) },
    { value: 'overridden', label: t('translation.edit.filter_overridden', { count: set?.overridden ?? 0 }) },
  ];
  if ((set?.orphan ?? 0) > 0 || props.editor.filter.value === 'orphan') {
    items.push({ value: 'orphan', label: t('translation.edit.filter_orphan', { count: set?.orphan ?? 0 }) });
  }
  return items;
});
</script>

<template>
  <UiTabs
    :model-value="editor.locale.value"
    :tabs="tabs"
    :label="t('translation.edit.locale_tabs')"
    @update:model-value="editor.openLocale"
  >
    <template #tab="{ tab }">
      {{ tab.label }}
      <template v-if="untranslatedOf(tab.id) > 0">
        <UiBadge tone="warning" :count="untranslatedOf(tab.id)" aria-hidden="true" />
        <span class="sr-only">{{ t('translation.edit.untranslated_badge', { count: untranslatedOf(tab.id) }) }}</span>
      </template>
    </template>
    <template v-for="tab in tabs" :key="tab.id" #[tab.id]>
      <template v-if="tab.id === editor.locale.value">
        <div class="mt-4 mb-3 flex flex-wrap items-center gap-2">
          <TranslationSearch v-model="editor.search.value" :label="t('translation.edit.search')" />
          <UiSegmentedControl
            v-model="editor.filter.value"
            :options="options"
            :label="t('translation.edit.filter_label')"
          />
        </div>
        <slot />
      </template>
    </template>
  </UiTabs>
</template>
