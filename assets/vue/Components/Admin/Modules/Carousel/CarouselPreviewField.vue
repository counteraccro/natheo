<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Aperçu du carrousel en cours d'édition au rendu du thème actif du site
 */
import { computed } from 'vue';
import SitePreview from '@admin/App/Screen/SitePreview.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { toCarouselContent } from '@/vue/Composables/Admin/Carousel/carouselPreview';
import type { FormScreenState } from '@/ts/Admin/Screen/FormScreen.type';
import type { AdminCarousel } from '@/ts/Admin/Api/AdminCarousel.type';
import type { CarouselContent } from '@/ts/Front/Api/PageContent.type';

const props = defineProps<{ data: Partial<AdminCarousel>; screen: FormScreenState<AdminCarousel> }>();

const { t } = useAdminContext();
const contentIn = (locale: string): CarouselContent => toCarouselContent(props.data, locale);
const visible = computed(() => contentIn(props.screen.currentLocale).images.length > 0);
</script>

<template>
  <SitePreview
    v-if="visible"
    path="carousel/preview"
    :data="contentIn"
    :locales="screen.locales"
    :initial-locale="screen.currentLocale"
    :title="t('carousel.preview.title')"
    :help="t('carousel.preview.help')"
    :dark-label="t('carousel.preview.dark')"
  />
  <p v-else class="m-0 text-sm text-fg-muted">{{ t('carousel.preview.empty') }}</p>
</template>
