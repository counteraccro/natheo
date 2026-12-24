<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Bloc des statistiques du site : une tuile par statistique renvoyée, liée à l'entrée de menu de son module
 */
import { onMounted, shallowRef } from 'vue';
import { AdminDashboardBlock, UiIcon, type DashboardBlockProps } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { SITE_STATISTICS, compactNumber } from '@/vue/Composables/Admin/Dashboard/siteStatistics';
import type { AdminSiteStatistic } from '@/ts/Admin/Api/AdminDashboard.type';

defineProps<DashboardBlockProps>();

const { api, t, menu, bootstrap } = useAdminContext();
const statistics = shallowRef<AdminSiteStatistic[] | null>(null);

onMounted(async () => {
  try {
    statistics.value = (await api.getCollection<AdminSiteStatistic>('/admin/site_statistics')).members;
  } catch {
    statistics.value = [];
  }
});

const tiles = (list: AdminSiteStatistic[]) =>
  list.flatMap((statistic) => {
    const view = SITE_STATISTICS[statistic.id];
    if (view === undefined) return [];
    return [
      {
        ...statistic,
        ...view,
        label: t(view.label),
        href: menu.hrefOf(view.menuItem),
        short: compactNumber(statistic.value, bootstrap.locale),
        exact: statistic.value.toLocaleString(bootstrap.locale),
      },
    ];
  });
</script>

<template>
  <AdminDashboardBlock
    v-if="statistics && statistics.length"
    :block="block"
    :title="t('dashboard.site_statistics.title')"
    bare
  >
    <div class="grid grid-cols-[repeat(auto-fit,minmax(170px,1fr))] max-md:grid-cols-1">
      <component
        :is="tile.href ? 'a' : 'div'"
        v-for="tile in tiles(statistics)"
        :key="tile.id"
        :href="tile.href"
        :title="tile.short === tile.exact ? undefined : tile.exact"
        class="ui-ring grid gap-1 px-5 py-4 text-inherit no-underline not-first:border-l not-first:border-line max-md:not-first:border-t max-md:not-first:border-l-0 [&[href]]:hover:bg-surface"
      >
        <span class="flex items-center gap-[7px] text-sm font-semibold text-fg-muted">
          <UiIcon :name="tile.icon" class="size-4 text-fg-subtle" />
          {{ tile.label }}
        </span>
        <strong
          class="text-[26px] leading-tight font-bold tracking-[-0.02em] tabular-nums"
          :class="tile.warning && tile.value > 0 ? 'text-warning' : ''"
          >{{ tile.short }}</strong
        >
      </component>
    </div>
  </AdminDashboardBlock>
</template>
