<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Pastilles des types de résultats : « Tout » puis chaque type qui a des résultats, avec son nombre
 */
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { GlobalSearch } from '@/vue/Composables/Admin/Search/useGlobalSearch';

defineProps<{ search: GlobalSearch; compact?: boolean }>();

const { t } = useAdminContext();
</script>

<template>
  <div class="flex flex-wrap gap-1.5" role="group" :aria-label="t('global_search.screen.filter_label')">
    <button
      v-for="chip in [
        { type: null, label: t('global_search.screen.filter_all'), total: search.total.value },
        ...search.hits.value.map((group) => ({
          type: group.view.type,
          label: t(group.view.label),
          total: group.total,
        })),
      ]"
      :key="chip.type ?? 'all'"
      type="button"
      :aria-pressed="search.type.value === chip.type"
      class="group ui-ring inline-flex cursor-pointer items-center gap-2 rounded-full border border-line-strong bg-bg pr-1.5 pl-3 font-semibold text-fg-muted hover:border-field hover:text-fg aria-pressed:border-fg aria-pressed:bg-fg aria-pressed:text-bg"
      :class="compact ? 'h-7 text-[12.5px]' : 'h-8 text-sm'"
      @click="search.setType(chip.type)"
    >
      {{ chip.label }}
      <span
        class="min-w-5 rounded-full bg-surface px-1.5 text-center text-xs leading-5 text-fg-muted tabular-nums group-aria-pressed:bg-bg/20 group-aria-pressed:text-bg"
        >{{ chip.total }}</span
      >
    </button>
  </div>
</template>
