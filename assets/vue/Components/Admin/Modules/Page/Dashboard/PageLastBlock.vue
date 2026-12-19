<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Bloc des dernières pages créées, avec leur auteur et leur statut
 */
import { computed } from 'vue';
import { AdminDashboardBlock, AdminDashboardList, type DashboardBlockProps } from '@ui';
import PageStatusBadge from '@admin/Modules/Page/PageStatusBadge.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useDashboardCollection } from '@/vue/Composables/Admin/Dashboard/useDashboardCollection';
import { formatRelative } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { AdminPage } from '@/ts/Admin/Api/AdminPage.type';

defineProps<DashboardBlockProps>();

const { t, bootstrap } = useAdminContext();
const { items } = useDashboardCollection<AdminPage>('/admin/pages', { 'order[createdAt]': 'desc' });

const rows = computed(() =>
  (items.value ?? []).map((page) => {
    const when = formatRelative(page.createdAt, bootstrap.locale);
    return {
      key: page.id,
      to: { name: 'page_edit', params: { id: page.id } },
      title: page.title,
      status: page.status,
      detail: page.author
        ? t('page.dashboard.last_detail', { author: page.author.login, when })
        : t('page.dashboard.last_detail_anonymous', { when }),
    };
  })
);
</script>

<template>
  <AdminDashboardBlock
    v-if="items"
    :block="block"
    :title="t('page.dashboard.last_title')"
    icon="file"
    :more="{ label: t('page.dashboard.more'), to: { name: 'page_index' } }"
  >
    <AdminDashboardList :items="rows" :empty="t('page.dashboard.empty')">
      <template #end="{ index }"><PageStatusBadge :value="rows[index].status" /></template>
    </AdminDashboardList>
  </AdminDashboardBlock>
</template>
