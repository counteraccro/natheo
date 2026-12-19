<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Choix d'un média dans une fenêtre de Natheo-Editor : bouton qui ouvre la médiathèque puis séparateur « ou », ou
 * encart du média choisi avec le bouton pour en changer
 */
import { UiButton } from '@ui';
import type { IconName } from '@/vue/Composables/Global/icons';
import type { MediaPickerChoice } from '@/vue/Composables/Admin/Media/useMediaPicker';

defineProps<{
  chosen: MediaPickerChoice | null;
  icon: IconName;
  pickLabel: string;
  changeLabel: string;
  orLabel: string;
  /** Ligne sous le titre du média choisi (dimensions, durée) */
  detail?: string;
  /** Miniature au format 16/10 plutôt que carrée */
  wide?: boolean;
  autofocus?: boolean;
}>();
const emit = defineEmits<{ pick: [] }>();
</script>

<template>
  <div v-if="chosen" class="flex items-center gap-3 rounded-md border border-line p-2.5">
    <img
      v-if="chosen.thumbnailUrl"
      :src="chosen.thumbnailUrl"
      alt=""
      :class="wide ? 'h-14 w-20' : 'size-14'"
      class="shrink-0 rounded-sm bg-surface object-cover"
    />
    <span class="grid min-w-0 flex-1 gap-0.5">
      <b class="truncate text-[13.5px] font-semibold">{{ chosen.title }}</b>
      <small v-if="detail" class="text-xs text-fg-subtle tabular-nums">{{ detail }}</small>
    </span>
    <UiButton size="sm" :icon="icon" @click="emit('pick')">{{ changeLabel }}</UiButton>
  </div>
  <template v-else>
    <UiButton :icon="icon" :autofocus="autofocus" @click="emit('pick')">{{ pickLabel }}</UiButton>
    <p class="m-0 flex items-center gap-3 text-xs text-fg-subtle" aria-hidden="true">
      <span class="h-px flex-1 bg-line" />{{ orLabel }}
      <span class="h-px flex-1 bg-line" />
    </p>
  </template>
</template>
