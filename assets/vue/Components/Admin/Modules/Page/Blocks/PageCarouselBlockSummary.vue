<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Résumé d'un bloc carrousel dans le plan de la page
 */
import { computed } from 'vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useCarouselChoice } from '@/vue/Composables/Admin/Carousel/useCarouselChoice';
import type { AdminPageBlock, AdminPageCarouselBlock } from '@/ts/Admin/Api/AdminPage.type';

const props = defineProps<{ block: AdminPageBlock }>();

const { t } = useAdminContext();
const { describe } = useCarouselChoice();
const carousel = computed(() => (props.block.content as AdminPageCarouselBlock).carousel);
</script>

<template>
  <span v-if="carousel" class="text-sm text-fg-muted">
    <b class="block font-[650] text-fg">{{ carousel.title }}</b>
    {{ describe(carousel) }}
    <template v-if="carousel.disabled"><br />{{ t('carousel.choice.disabled') }}</template>
  </span>
  <span v-else class="text-sm text-fg-subtle italic">{{ t('page.block.carousel_none') }}</span>
</template>
