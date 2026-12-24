<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Recherche et filtre de la liste des domaines
 */
import { computed } from 'vue';
import { UiSegmentedControl, type SegmentedOption } from '@ui';
import TranslationSearch from '@admin/Modules/Translation/TranslationSearch.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type {
  TranslationDomainFilter,
  TranslationDomains,
} from '@/vue/Composables/Admin/Translation/useTranslationDomains';

const props = defineProps<{ state: TranslationDomains }>();

const { t } = useAdminContext();
const options = computed<SegmentedOption<TranslationDomainFilter>[]>(() => [
  { value: 'all', label: t('translation.domains.filter_all', { count: props.state.counts.value.all }) },
  {
    value: 'untranslated',
    label: t('translation.domains.filter_untranslated', { count: props.state.counts.value.untranslated }),
  },
  {
    value: 'overridden',
    label: t('translation.domains.filter_overridden', { count: props.state.counts.value.overridden }),
  },
]);
</script>

<template>
  <TranslationSearch v-model="state.search.value" :label="t('translation.domains.search')" />
  <UiSegmentedControl v-model="state.filter.value" :options="options" :label="t('translation.domains.filter_label')" />
</template>
