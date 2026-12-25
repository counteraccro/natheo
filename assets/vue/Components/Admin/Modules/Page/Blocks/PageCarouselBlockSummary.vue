<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Résumé d'un bloc carrousel dans le plan de la page
 */
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useCarouselBlock } from '@/vue/Composables/Admin/Page/useCarouselBlock';
import type { AdminPageBlock } from '@/ts/Admin/Api/AdminPage.type';

const props = defineProps<{ block: AdminPageBlock }>();

const { t } = useAdminContext();
const { carousel, describe } = useCarouselBlock(() => props.block);
</script>

<template>
  <span v-if="carousel" class="text-sm text-fg-muted">
    <b class="block font-[650] text-fg">{{ carousel.title }}</b>
    {{ describe(carousel) }}
    <template v-if="carousel.disabled"><br />{{ t('page.block.carousel_disabled') }}</template>
  </span>
  <span v-else class="text-sm text-fg-subtle italic">{{ t('page.block.carousel_none') }}</span>
</template>
