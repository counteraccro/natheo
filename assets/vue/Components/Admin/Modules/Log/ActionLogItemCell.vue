<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Élément d'une action du journal : libellé au moment de l'action, ressource et identifiant
 */
import type { AdminActionLog } from '@/ts/Admin/Api/AdminActionLog.type';

defineProps<{ row: AdminActionLog }>();
</script>

<template>
  <span class="grid min-w-0 gap-0.5">
    <b class="font-semibold [overflow-wrap:anywhere]">{{ row.label || '–' }}</b>
    <small class="font-mono text-xs text-fg-subtle"
      >{{ row.resource }}<template v-if="row.resourceId"> #{{ row.resourceId }}</template></small
    >
  </span>
</template>
