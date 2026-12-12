<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Champ de recherche du module, sans libellé visible ; Échap le vide
 */
import { UiIcon } from '@ui';
import { CONTROL_CLASSES } from '@/vue/Composables/Admin/Ui/controlClasses';

defineProps<{ label: string }>();
const model = defineModel<string>({ required: true });
</script>

<template>
  <div class="relative min-w-[200px] flex-[0_1_280px]">
    <UiIcon
      name="search"
      class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-fg-subtle"
    />
    <input
      v-model="model"
      type="search"
      autocomplete="off"
      :placeholder="label"
      :aria-label="label"
      :class="[CONTROL_CLASSES, 'h-9 pr-3 pl-9 text-sm']"
      @keydown.esc="model = ''"
    />
  </div>
</template>
