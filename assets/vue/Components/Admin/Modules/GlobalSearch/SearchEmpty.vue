<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Recherche sans résultat : terme trop court ou rien trouvé
 */
import { UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';

defineProps<{ term: string; tooShort: boolean; compact?: boolean }>();

const { t } = useAdminContext();
</script>

<template>
  <div
    class="grid justify-items-center gap-1.5 text-center text-fg-muted"
    :class="compact ? 'px-[18px] py-8' : 'px-6 py-12'"
  >
    <UiIcon name="search" class="size-7 text-fg-subtle" />
    <template v-if="tooShort">
      <strong class="text-md text-fg">{{ t('global_search.screen.short_title') }}</strong>
      <p class="m-0 max-w-[46ch]">{{ t('global_search.screen.short_text') }}</p>
    </template>
    <template v-else>
      <strong class="text-md text-fg">{{ t('global_search.screen.empty_title', { term }) }}</strong>
      <p class="m-0 max-w-[46ch]">{{ t('global_search.screen.empty_text') }}</p>
    </template>
  </div>
</template>
