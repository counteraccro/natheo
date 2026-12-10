<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ligne d'action du compte : titre, explication et bouton ou état à droite
 */
defineProps<{ title: string; help: string }>();
</script>

<template>
  <li class="flex flex-wrap items-center gap-4 border-t border-line py-3 first:border-t-0 first:pt-0 last:pb-0">
    <span class="min-w-[220px] flex-1">
      <span class="block font-[650] text-fg">{{ title }}</span>
      <span class="mt-0.5 block text-[13px] text-fg-muted">{{ help }}</span>
    </span>
    <slot />
  </li>
</template>
