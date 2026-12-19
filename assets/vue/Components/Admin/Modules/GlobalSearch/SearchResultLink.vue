<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lien vers l'écran d'un résultat : routeur pour un écran de l'application, page rechargée sinon
 */
import { RouterLink, type RouteLocationRaw } from 'vue-router';

defineProps<{ to: RouteLocationRaw | string }>();
defineSlots<{ default?: () => unknown }>();
</script>

<template>
  <a v-if="typeof to === 'string'" :href="to"><slot /></a>
  <RouterLink v-else :to="to"><slot /></RouterLink>
</template>
