<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Partie d'un écran du compte dans le volet de l'établi : titre et explication à gauche, contenu à droite
 */
defineProps<{ title: string; description?: string; danger?: boolean }>();
</script>

<template>
  <section
    class="grid grid-cols-[200px_minmax(0,1fr)] gap-6 border-t border-line py-[22px] max-[860px]:grid-cols-1 max-[860px]:gap-3"
  >
    <div>
      <h2 class="m-0 text-sm font-[650]" :class="{ 'text-danger': danger }">{{ title }}</h2>
      <p v-if="description" class="m-0 mt-1 text-[13px] text-fg-subtle">{{ description }}</p>
    </div>
    <div class="flex min-w-0 flex-col gap-4">
      <slot />
    </div>
  </section>
</template>
