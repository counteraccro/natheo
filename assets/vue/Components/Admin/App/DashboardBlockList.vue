<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lignes d'un bloc du tableau de bord : titre, texte et précision à gauche, état de l'élément à droite (slot end) ;
 * survol et marges lus dans les variables posées par le cadre du thème
 */
import { RouterLink } from 'vue-router';
import type { DashboardListItem } from '@/ts/Admin/Dashboard/DashboardBlockList.type';

defineProps<{ items: DashboardListItem[]; empty: string }>();
defineSlots<{ end?: (props: { item: DashboardListItem; index: number }) => unknown }>();
</script>

<template>
  <ul v-if="items.length" class="m-0 list-none p-0 py-1">
    <li v-for="(item, index) in items" :key="item.key">
      <RouterLink
        :to="item.to"
        class="ui-ring grid grid-cols-[minmax(0,1fr)_auto] items-center gap-3.5 rounded-[var(--dashboard-row-radius,0)] px-[var(--dashboard-row-x,20px)] py-[9px] text-inherit no-underline hover:bg-[var(--dashboard-row-hover,var(--surface))]"
      >
        <span class="grid min-w-0 gap-0.5">
          <strong class="truncate font-semibold">
            <span v-if="item.rank !== undefined" class="inline-block w-[22px] text-fg-subtle tabular-nums">{{
              item.rank
            }}</span>
            {{ item.title }}
          </strong>
          <span v-if="item.text" class="truncate text-sm text-fg-muted">{{ item.text }}</span>
          <small v-if="item.detail" class="truncate text-[12.5px] text-fg-subtle">{{ item.detail }}</small>
        </span>
        <span class="justify-self-end"><slot name="end" :item="item" :index="index" /></span>
      </RouterLink>
    </li>
  </ul>
  <p v-else class="m-0 px-[var(--dashboard-row-x,20px)] py-[22px] text-fg-subtle">{{ empty }}</p>
</template>
