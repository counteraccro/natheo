<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Avancement d'un domaine dans une langue : nombre de clés quand tout est traduit, sinon jauge et clés à traduire
 */
import { computed } from 'vue';
import { UiIcon, UiProgress } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdminTranslationLocaleStatistic } from '@/ts/Admin/Api/AdminTranslation.type';

const props = defineProps<{ statistic: AdminTranslationLocaleStatistic }>();

const { t } = useAdminContext();
const done = computed(() => props.statistic.total - props.statistic.untranslated);
</script>

<template>
  <span v-if="statistic.untranslated === 0" class="inline-flex items-center gap-1.5 text-fg-muted tabular-nums">
    <UiIcon name="check" class="size-4 text-success" />
    {{ t('translation.progress.complete', { count: statistic.total }) }}
  </span>
  <span v-else class="grid gap-1.5">
    <UiProgress
      :label="t('translation.progress.label', { done, total: statistic.total })"
      :value="done"
      :max="Math.max(1, statistic.total)"
    />
    <small class="text-xs text-fg-subtle tabular-nums">
      <b class="font-[650] text-warning">{{
        t('translation.progress.untranslated', { count: statistic.untranslated })
      }}</b>
      {{ t('translation.progress.total', { total: statistic.total }) }}
    </small>
  </span>
</template>
