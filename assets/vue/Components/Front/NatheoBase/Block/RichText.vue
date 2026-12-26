<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Texte de Natheo-Base rendu par l'API, avec les carrousels qu'il cite
 */
import { useTemplateRef } from 'vue';
import BlockCarousel from '@/vue/Components/Front/NatheoBase/Block/BlockCarousel.vue';
import { useTextCarousels } from '@/vue/Composables/Front/useTextCarousels';
import type { CarouselContent } from '@/ts/Front/Api/PageContent.type';

defineOptions({ inheritAttrs: false });
const props = defineProps<{ html: string; carousels: CarouselContent[] }>();
const root = useTemplateRef<HTMLElement>('root');
const found = useTextCarousels(
  root,
  () => props.html,
  () => props.carousels
);
</script>

<template>
  <div ref="root" class="natheo-base-content" v-bind="$attrs" v-html="html" />
  <Teleport v-for="(carousel, i) in found" :key="i" :to="carousel.target">
    <BlockCarousel :content="carousel.content" in-text />
  </Teleport>
</template>
