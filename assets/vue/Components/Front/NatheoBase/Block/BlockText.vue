<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Bloc texte du thème Natheo-Base, HTML rendu par l'API
 */
import RichText from '@/vue/Components/Front/NatheoBase/Block/RichText.vue';
import type { TextContent } from '@/ts/Front/Api/PageContent.type';

defineProps<{ content: TextContent }>();
</script>

<template>
  <RichText :html="content.html" :carousels="content.carousels" />
</template>
