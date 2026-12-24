<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Cloche des notifications de la barre du haut, avec le nombre de non lues en pastille
 */
import UiButton from '@admin/Ui/Form/UiButton.vue';
import { useUiLabels } from '@/vue/Composables/Admin/Ui/useUiLabels';

withDefaults(
  defineProps<{
    /** Notifications non lues */
    count?: number;
    /** Pastille rapprochée du coin, pour une barre basse */
    compact?: boolean;
  }>(),
  { count: 0, compact: false }
);
const emit = defineEmits<{ open: [] }>();

const labels = useUiLabels();
</script>

<template>
  <span class="relative inline-flex">
    <UiButton
      variant="ghost"
      icon="bell"
      :aria-label="count ? labels.header.notificationsUnread(count) : labels.header.notifications"
      @click="emit('open')"
    />
    <span
      v-if="count"
      class="pointer-events-none absolute grid h-4 min-w-4 place-items-center rounded-full bg-primary px-1 text-[10px] font-bold text-on-primary"
      :class="compact ? 'top-0.5 right-0.5' : 'top-1 right-1'"
      aria-hidden="true"
    >
      {{ count > 99 ? '99+' : count }}
    </span>
  </span>
</template>
