<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * État de la sauvegarde automatique de l'éditeur de page : point de couleur et texte
 */
import type { AutosaveTone } from '@/vue/Composables/Admin/Page/usePageActions';

defineProps<{ text: string; tone: AutosaveTone }>();
</script>

<template>
  <span class="flex items-center gap-2 text-sm text-fg-muted" role="status">
    <span
      class="size-2 shrink-0 rounded-full"
      :class="{ 'bg-success': tone === 'success', 'bg-warning': tone === 'warning', 'bg-danger': tone === 'danger' }"
      aria-hidden="true"
    ></span>
    {{ text }}
  </span>
</template>
