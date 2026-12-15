<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Nom d'une requête, colonne de la liste, suivi du début de son SQL
 */
import { computed } from 'vue';
import type { AdminSqlQuery } from '@/ts/Admin/Api/AdminSqlQuery.type';

const props = defineProps<{ row: Record<string, unknown>; value: unknown }>();

const query = computed(() => (props.row as unknown as AdminSqlQuery).query.replace(/\s+/g, ' ').trim());
</script>

<template>
  <span class="flex min-w-0 flex-col gap-0.5">
    <span class="font-medium text-fg">{{ value }}</span>
    <code class="block max-w-[60ch] truncate font-mono text-[12.5px] text-fg-muted" :title="query">{{ query }}</code>
  </span>
</template>
