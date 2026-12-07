<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Champ de la recherche globale de l'écran des résultats : le terme envoyé change l'adresse
 */
import { ref, watch } from 'vue';
import { UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { SEARCH_MAX_LENGTH } from '@/vue/Composables/Admin/Search/useGlobalSearch';

const props = defineProps<{ term: string; compact?: boolean }>();
const emit = defineEmits<{ submit: [term: string] }>();

const { t } = useAdminContext();
const value = ref(props.term);
watch(
  () => props.term,
  (term) => (value.value = term)
);
</script>

<template>
  <form role="search" class="relative" @submit.prevent="emit('submit', value)">
    <UiIcon
      name="search"
      class="pointer-events-none absolute top-1/2 -translate-y-1/2 text-fg-subtle"
      :class="compact ? 'left-3 size-[18px]' : 'left-4 size-5'"
    />
    <input
      v-model="value"
      type="search"
      :maxlength="SEARCH_MAX_LENGTH"
      :aria-label="t('global_search.screen.field')"
      :placeholder="t('global_search.screen.field')"
      class="w-full border border-line-strong bg-bg font-medium text-fg outline-none placeholder:text-fg-subtle focus:border-primary focus:shadow-[0_0_0_3px_color-mix(in_srgb,var(--primary)_18%,transparent)]"
      :class="
        compact
          ? 'h-10 rounded-[10px] pr-3 pl-[38px] text-[15px]'
          : 'h-[52px] rounded-xl pr-4 pl-12 text-[17px] shadow-panel'
      "
    />
  </form>
</template>
