<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Pages des résultats d'un type : précédents, position, suivants
 */
import { UiButton } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { GlobalSearch } from '@/vue/Composables/Admin/Search/useGlobalSearch';

defineProps<{ search: GlobalSearch }>();

const { t } = useAdminContext();
</script>

<template>
  <nav
    v-if="search.lastPage.value > 1"
    class="flex items-center justify-center gap-3 px-3 pt-2 pb-3.5 text-sm text-fg-subtle"
    :aria-label="t('global_search.screen.pages')"
  >
    <UiButton
      size="sm"
      icon="chevron-left"
      :disabled="search.page.value <= 1"
      @click="search.setPage(search.page.value - 1)"
      >{{ t('global_search.screen.previous') }}</UiButton
    >
    <span>{{ t('global_search.screen.position', { page: search.page.value, last: search.lastPage.value }) }}</span>
    <UiButton
      size="sm"
      :disabled="search.page.value >= search.lastPage.value"
      @click="search.setPage(search.page.value + 1)"
      >{{ t('global_search.screen.next') }}</UiButton
    >
  </nav>
</template>
