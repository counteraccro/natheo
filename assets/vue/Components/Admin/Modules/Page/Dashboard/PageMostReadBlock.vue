<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Bloc des pages les plus lues, avec leur rang et leur nombre de lectures
 */
import { computed } from 'vue';
import { AdminDashboardBlock, AdminDashboardList, type DashboardBlockProps } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useDashboardCollection } from '@/vue/Composables/Admin/Dashboard/useDashboardCollection';
import type { AdminPage } from '@/ts/Admin/Api/AdminPage.type';

defineProps<DashboardBlockProps>();

const { t } = useAdminContext();
const { items } = useDashboardCollection<AdminPage>('/admin/pages', { 'order[readCount]': 'desc' });

const rows = computed(() =>
  (items.value ?? []).map((page, index) => ({
    key: page.id,
    to: { name: 'page_edit', params: { id: page.id } },
    title: page.title,
    rank: index + 1,
    reads: page.readCount,
  }))
);
</script>

<template>
  <AdminDashboardBlock
    v-if="items"
    :block="block"
    :title="t('page.dashboard.most_read_title')"
    icon="eye"
    :more="{ label: t('page.dashboard.more'), to: { name: 'page_index', query: { 'order[readCount]': 'desc' } } }"
  >
    <AdminDashboardList :items="rows" :empty="t('page.dashboard.empty')">
      <template #end="{ index }">
        <span class="text-sm whitespace-nowrap text-fg-muted tabular-nums">
          {{ t('page.dashboard.most_read_reads', { count: rows[index].reads }) }}
        </span>
      </template>
    </AdminDashboardList>
  </AdminDashboardBlock>
</template>
