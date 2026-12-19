<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Bloc des pages en attente de validation, de la plus ancienne soumission à la plus récente
 */
import { computed } from 'vue';
import { AdminDashboardBlock, AdminDashboardList, UiIcon, type DashboardBlockProps } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useDashboardCollection } from '@/vue/Composables/Admin/Dashboard/useDashboardCollection';
import { formatRelative } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { AdminPage } from '@/ts/Admin/Api/AdminPage.type';

defineProps<DashboardBlockProps>();

const { t, bootstrap } = useAdminContext();
const { items, total } = useDashboardCollection<AdminPage>('/admin/pages', {
  validation: 'pending',
  'order[validationAt]': 'asc',
});

const rows = computed(() =>
  (items.value ?? []).map((page) => {
    const when = formatRelative(page.validation?.at, bootstrap.locale);
    const author = page.validation?.user?.login;
    return {
      key: page.id,
      to: { name: 'page_edit', params: { id: page.id } },
      title: page.title,
      detail: author
        ? t('page.dashboard.pending_detail', { author, when })
        : t('page.dashboard.pending_detail_anonymous', { when }),
    };
  })
);
</script>

<template>
  <AdminDashboardBlock
    v-if="items"
    :block="block"
    :title="t('page.dashboard.pending_title')"
    icon="hourglass"
    :count="total"
    :more="{ label: t('page.dashboard.pending_more'), to: { name: 'page_index', query: { validation: 'pending' } } }"
  >
    <AdminDashboardList :items="rows" :empty="t('page.dashboard.pending_empty')">
      <template #end><UiIcon name="chevron-right" class="size-4 text-fg-subtle" /></template>
    </AdminDashboardList>
  </AdminDashboardBlock>
</template>
