<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Résumé d'un bloc FAQ dans le plan de la page
 */
import { computed } from 'vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdminPageBlock, AdminPageFaqBlock } from '@/ts/Admin/Api/AdminPage.type';

const props = defineProps<{ block: AdminPageBlock }>();

const { t } = useAdminContext();
const faq = computed(() => (props.block.content as AdminPageFaqBlock).faq);
</script>

<template>
  <span v-if="faq" class="text-sm text-fg-muted">
    <b class="block font-[650] text-fg">{{ faq.title }}</b>
    <template v-if="faq.disabled">{{ t('page.block.faq_disabled') }}</template>
  </span>
  <span v-else class="text-sm text-fg-subtle italic">{{ t('page.block.faq_none') }}</span>
</template>
