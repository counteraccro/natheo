<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Aperçu d'un carrousel dans le thème, affiché par le formulaire des carrousels
 */
import { createFrontContext } from '@/vue/Composables/Front/useFrontContext';
import { usePreviewFrame } from '@/vue/Composables/Front/usePreviewFrame';
import BlockCarousel from '@/vue/Components/Front/NatheoHorizon/Block/BlockCarousel.vue';
import type { FrontThemeProps } from '@/ts/Front/FrontProps.type';
import type { CarouselContent } from '@/ts/Front/Api/PageContent.type';

const props = defineProps<FrontThemeProps>();
createFrontContext(props);
const carousel = usePreviewFrame<CarouselContent>();
</script>

<template>
  <!-- Le cadre prend la hauteur du contenu : une image limitée par la hauteur de la fenêtre la ferait varier sans fin -->
  <div class="p-5 [--carousel-max-h:none] [--carousel-viewer-min-h:40rem]">
    <BlockCarousel v-if="carousel" :content="carousel" />
  </div>
</template>
