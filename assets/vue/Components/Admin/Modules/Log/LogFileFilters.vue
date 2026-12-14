<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtres de la liste des fichiers de log : environnement, canal, jour du nom du fichier
 */
import { computed } from 'vue';
import { UiInput, UiSegmentedControl, UiSelect } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { dayOf, type LogFiles, type LogPeriod } from '@/vue/Composables/Admin/Log/useLogFiles';
import { LOG_CHANNELS } from '@/vue/Composables/Admin/Log/logFormat';

const props = defineProps<{ state: LogFiles }>();

const { t } = useAdminContext();
const filters = props.state.filters;
const today = dayOf(new Date());

const environments = computed(() => [
  {
    value: '',
    label: t('log.files.environment_option', { name: t('log.files.environment_all'), count: props.state.countOf('') }),
  },
  ...props.state.environments.value.map((name) => ({
    value: name,
    label: t('log.files.environment_option', { name, count: props.state.countOf(name) }),
  })),
]);
const channels = computed(() => [
  { value: '', label: t('log.files.channel_all') },
  ...Object.entries(LOG_CHANNELS).map(([value, label]) => ({ value, label: t(label) })),
]);
const periods = computed(() => [
  { value: 'all' as LogPeriod, label: t('log.files.period_all') },
  { value: 'today' as LogPeriod, label: t('log.files.period_today') },
  { value: 'yesterday' as LogPeriod, label: t('log.files.period_yesterday') },
]);
const date = computed({
  get: () => (filters.period === 'date' ? filters.date : ''),
  set: (value: string) => {
    filters.date = value;
    filters.period = value === '' ? 'all' : 'date';
  },
});
</script>

<template>
  <div class="grid gap-2.5">
    <UiSegmentedControl
      v-model="filters.environment"
      :options="environments"
      :label="t('log.files.environment_label')"
    />
    <UiSelect v-model="filters.channel" :options="channels" size="sm" :aria-label="t('log.files.channel_label')" />
    <div class="flex flex-wrap items-center gap-2">
      <UiSegmentedControl
        :model-value="filters.period === 'date' ? undefined : filters.period"
        :options="periods"
        :label="t('log.files.period_label')"
        @update:model-value="(value) => (filters.period = value)"
      />
      <UiInput
        v-model="date"
        type="date"
        :max="today"
        class="h-8 w-[150px] text-[12.5px]"
        :aria-label="t('log.files.date_label')"
      />
    </div>
  </div>
</template>
