<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Résumé d'un bloc listing dans le plan de la page
 */
import { computed } from 'vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { pageCategoryLabel } from '@/vue/Composables/Admin/Page/pageStates';
import type { AdminPageBlock, AdminPageListingBlock } from '@/ts/Admin/Api/AdminPage.type';

const props = defineProps<{ block: AdminPageBlock }>();

const { t } = useAdminContext();
const category = computed(() => t(pageCategoryLabel((props.block.content as AdminPageListingBlock).category)));
</script>

<template>
  <span class="text-sm text-fg-muted">{{ t('page.block.listing_summary', { category }) }}</span>
</template>
