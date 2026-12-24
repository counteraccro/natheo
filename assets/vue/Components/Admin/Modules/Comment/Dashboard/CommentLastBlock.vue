<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Bloc des derniers commentaires reçus : auteur, extrait, page commentée et statut
 */
import { computed } from 'vue';
import { AdminDashboardBlock, AdminDashboardList, type DashboardBlockProps } from '@ui';
import CommentStatusBadge from '@admin/Modules/Comment/CommentStatusBadge.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useDashboardCollection } from '@/vue/Composables/Admin/Dashboard/useDashboardCollection';
import { formatRelative } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { AdminComment } from '@/ts/Admin/Api/AdminComment.type';

defineProps<DashboardBlockProps>();

const { t, bootstrap } = useAdminContext();
const { items } = useDashboardCollection<AdminComment>('/admin/comments', { 'order[createdAt]': 'desc' });

const rows = computed(() =>
  (items.value ?? []).map((comment) => {
    const when = formatRelative(comment.createdAt, bootstrap.locale);
    return {
      key: comment.id,
      to: { name: 'comment_edit', params: { id: comment.id } },
      title: comment.author,
      text: comment.excerpt,
      status: comment.status,
      detail: comment.page
        ? t('comment.dashboard.last_detail', { page: comment.page.title, when })
        : t('comment.dashboard.last_detail_anonymous', { when }),
    };
  })
);
</script>

<template>
  <AdminDashboardBlock
    v-if="items"
    :block="block"
    :title="t('comment.dashboard.last_title')"
    icon="message"
    :more="{ label: t('comment.dashboard.more'), to: { name: 'comment_index' } }"
  >
    <AdminDashboardList :items="rows" :empty="t('comment.dashboard.empty')">
      <template #end="{ index }"><CommentStatusBadge :value="rows[index].status" /></template>
    </AdminDashboardList>
  </AdminDashboardBlock>
</template>
