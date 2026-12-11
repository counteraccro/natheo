<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Éditeur d'un bloc listing : catégorie des pages listées
 */
import { computed } from 'vue';
import { UiField, UiSelect } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { PAGE_CATEGORIES } from '@/vue/Composables/Admin/Page/pageStates';
import type { AdminPageBlock, AdminPageListingBlock } from '@/ts/Admin/Api/AdminPage.type';

const props = defineProps<{ block: AdminPageBlock; index: number; readonly: boolean }>();

const { t } = useAdminContext();
const content = computed(() => props.block.content as AdminPageListingBlock);
const options = computed(() =>
  PAGE_CATEGORIES.map((category) => ({ value: category.value, label: t(category.label) }))
);
</script>

<template>
  <UiField
    :label="t('page.block.listing_label')"
    :help="t('page.block.listing_help')"
    :name="`blocks[${index}].content.category`"
  >
    <UiSelect v-model="content.category" :options="options" :disabled="readonly" class="max-w-80" />
  </UiField>
</template>
