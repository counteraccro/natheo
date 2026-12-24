<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Format d'un carrousel, colonne de la liste
 */
import { computed } from 'vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { CAROUSEL_FORMATS } from '@/vue/Composables/Admin/Carousel/carouselFormats';

defineOptions({ inheritAttrs: false });
const props = defineProps<{ value: unknown }>();

const { t } = useAdminContext();
const label = computed(() => CAROUSEL_FORMATS.find((format) => format.value === props.value)?.label);
</script>

<template>
  <span class="whitespace-nowrap">{{ label ? t(label) : '' }}</span>
</template>
