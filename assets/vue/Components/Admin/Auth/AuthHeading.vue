<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Titre et introduction d'un écran d'authentification
 */
defineProps<{ title: string; lead?: string }>();
</script>

<template>
  <h1 class="m-0 text-[28px] leading-tight font-bold tracking-[-0.02em]">{{ title }}</h1>
  <p v-if="lead || $slots.default" class="mt-2.5 mb-7 max-w-[34ch] text-[15px] leading-normal text-fg-muted">
    <slot>{{ lead }}</slot>
  </p>
</template>
